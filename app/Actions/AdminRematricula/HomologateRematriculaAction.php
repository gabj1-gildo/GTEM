<?php

namespace App\Actions\AdminRematricula;

use App\Models\FilaEspera;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\SolicitacaoRematricula;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HomologateRematriculaAction
{
    public function execute(SolicitacaoRematricula $rematricula): SolicitacaoRematricula
    {
        if ($rematricula->status !== 'PENDENTE') {
            throw ValidationException::withMessages([
                'rematricula' => 'Esta solicitação já foi analisada anteriormente.',
            ]);
        }

        return DB::transaction(function () use ($rematricula) {
            $anoLetivo = (int) ($rematricula->ano_letivo_alvo ?: (session('ano_letivo_selecionado') ?: \App\Models\AnoLetivo::getAtivo()->ano));
            $userId = auth()->id();

            $rematricula->update([
                'status' => 'HOMOLOGADO',
                'homologado_por_user_id' => $userId,
                'homologado_em' => now(),
            ]);

            foreach ($rematricula->itens as $item) {
                if (!$item->linha_id) {
                    $item->update(['status' => 'HOMOLOGADO']);
                    continue;
                }

                $linha = Linha::query()->with('veiculo')->whereKey($item->linha_id)->lockForUpdate()->first();
                $lotacaoAtual = MatriculaTransporte::where('linha_id', $item->linha_id)
                    ->where('ano_letivo', $anoLetivo)
                    ->where('status_vaga', 'ATIVA')
                    ->count();

                $capacidadeLinha = $linha?->capacidade ?: ($linha?->veiculo?->capacidade_passageiros ?: 40);

                if ($linha && $lotacaoAtual < $capacidadeLinha) {
                    // RN-01: Vaga disponível -> Deferir e gerar Termo de Autorização
                    $totalMatriculasAno = MatriculaTransporte::where('ano_letivo', $anoLetivo)->count() + 1;
                    $numeroTermo = str_pad((string) $totalMatriculasAno, 4, '0', STR_PAD_LEFT) . '/' . $anoLetivo;

                    $responsavel = $item->aluno?->responsavel;
                    $codigoFamiliar = $responsavel?->codigo_acesso ?: sprintf('GTEM-%04d', $responsavel?->id ?? 1);
                    $matriculasFamiliaCount = MatriculaTransporte::whereHas('aluno', function ($aq) use ($responsavel) {
                        $aq->where('responsavel_id', $responsavel->id);
                    })->count() + 1;
                    $identificadorMatricula = sprintf('%s/%02d', $codigoFamiliar, $matriculasFamiliaCount);

                    MatriculaTransporte::updateOrCreate(
                        [
                            'aluno_id' => $item->aluno_id,
                            'ano_letivo' => $anoLetivo,
                            'turno' => $item->turno,
                        ],
                        [
                            'escola_id' => $item->escola_id,
                            'linha_id' => $item->linha_id,
                            'status_vaga' => 'ATIVA',
                            'numero_termo_anual' => $numeroTermo,
                            'identificador_matricula' => $identificadorMatricula,
                            'data_inicio' => now()->toDateString(),
                        ]
                    );

                    $item->update(['status' => 'HOMOLOGADO']);
                } else {
                    // RN-02: Linha lotada -> Enfileirar automaticamente na Fila de Espera
                    $posicao = FilaEspera::where('linha_id', $item->linha_id)
                        ->where('ano_letivo', $anoLetivo)
                        ->where('status', 'AGUARDANDO')
                        ->count() + 1;

                    FilaEspera::create([
                        'linha_id' => $item->linha_id,
                        'aluno_id' => $item->aluno_id,
                        'escola_id' => $item->escola_id,
                        'ano_letivo' => $anoLetivo,
                        'turno' => $item->turno,
                        'posicao' => $posicao,
                        'status' => 'AGUARDANDO',
                        'observacoes' => "Rematrícula homologada, porém linha lotada no Ano Letivo {$anoLetivo} ({$lotacaoAtual}/{$capacidadeLinha}). Protocolo {$rematricula->protocolo}",
                    ]);

                    $item->update(['status' => 'FILA_ESPERA']);
                }
            }

            return $rematricula->fresh(['itens.aluno', 'itens.linha', 'itens.escola', 'homologadoPor']);
        });
    }
}
