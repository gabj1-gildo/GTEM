<?php

namespace App\Actions\Rematricula;

use App\Models\Escola;
use App\Models\Linha;
use App\Models\Responsavel;
use App\Models\SolicitacaoRematricula;
use App\Models\SolicitacaoRematriculaItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubmitRematriculaAction
{
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $responsavel = Responsavel::findOrFail($data['responsavel_id']);

            // Atualiza telefone e endereço se alterados pelo pai/mãe
            $responsavel->update([
                'telefone_principal' => $data['telefone_principal'] ?? $responsavel->telefone_principal,
                'endereco_residencial' => $data['endereco_residencial'] ?? $responsavel->endereco_residencial,
                'bairro_comunidade' => $data['bairro_comunidade'] ?? $responsavel->bairro_comunidade,
            ]);

            // Gera protocolo único anual da solicitação (Origem Responsável: sufixo -R)
            $ano = date('Y');
            $anoLetivoAlvo = (int) ($data['ano_letivo_alvo'] ?? \App\Models\AnoLetivo::where('permite_rematricula', true)->latest('ano')->value('ano') ?? $ano);
            $seq = SolicitacaoRematricula::whereYear('created_at', $ano)->count() + 1;
            $protocolo = sprintf("GTEM-%04d/%s-R", $seq, $anoLetivoAlvo);
            while (SolicitacaoRematricula::where('protocolo', $protocolo)->exists()) {
                $seq++;
                $protocolo = sprintf("GTEM-%04d/%s-R", $seq, $anoLetivoAlvo);
            }

            $solicitacao = SolicitacaoRematricula::create([
                'responsavel_id' => $responsavel->id,
                'protocolo' => $protocolo,
                'ano_letivo_alvo' => $anoLetivoAlvo,
                'status' => 'PENDENTE',
                'observacoes' => $data['observacoes'] ?? null,
            ]);

            $itensResumo = [];

            foreach ($data['filhos'] as $filhoData) {
                if (empty($filhoData['selecionado'])) continue;

                $pertenceFamilia = \App\Models\Aluno::where('id', $filhoData['aluno_id'])
                    ->where('responsavel_id', $responsavel->id)
                    ->exists();

                if (!$pertenceFamilia) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'filhos' => 'Um dos estudantes informados não pertence ao responsável legal autenticado.',
                    ]);
                }

                $item = SolicitacaoRematriculaItem::create([
                    'solicitacao_rematricula_id' => $solicitacao->id,
                    'aluno_id' => $filhoData['aluno_id'],
                    'escola_id' => $filhoData['escola_id'],
                    'linha_id' => $filhoData['linha_id'],
                    'turno' => $filhoData['turno'] ?? 'MANHA',
                    'serie' => $filhoData['serie'] ?? null,
                    'status' => 'PENDENTE',
                ]);

                $aluno = $item->aluno;
                $escola = Escola::find($filhoData['escola_id']);
                $linha = Linha::find($filhoData['linha_id']);

                $itensResumo[] = [
                    'id' => $item->id,
                    'aluno_id' => $item->aluno_id,
                    'aluno_nome' => $aluno?->nome ?? 'Estudante',
                    'escola_nome' => $escola?->nome ?? 'Escola',
                    'linha_nome' => $linha?->nome ?? 'Rota',
                    'turno' => $filhoData['turno'] ?? 'MANHA',
                ];
            }

            return [
                'protocolo' => $protocolo,
                'data_solicitacao' => Carbon::now()->format('d/m/Y H:i'),
                'responsavel_nome' => $responsavel->nome,
                'total_filhos' => count($itensResumo),
                'itens' => $itensResumo,
            ];
        });
    }
}
