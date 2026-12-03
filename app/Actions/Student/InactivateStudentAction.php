<?php

namespace App\Actions\Student;

use App\Models\Aluno;
use App\Models\AnoLetivo;
use App\Models\FilaEspera;
use App\Models\MatriculaTransporte;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InactivateStudentAction
{
    public function execute(Aluno $aluno, array $data): array
    {
        return DB::transaction(function () use ($aluno, $data) {
            $anoLetivo = (int) (session('ano_letivo_selecionado') ?: (AnoLetivo::getAtivo()->ano ?? 2026));
            $motivo = $data['motivo'] ?? 'DESISTENTE';
            $excluirCadastro = (bool) ($data['excluir_cadastro'] ?? false);

            // 1. Localizar e encerrar a matrícula de transporte ativa
            $matricula = $aluno->matriculasTransporte()
                ->where('ano_letivo', $anoLetivo)
                ->where('status_vaga', 'ATIVA')
                ->first() ?? $aluno->matriculaAtiva;

            $linhaNome = null;
            $proximoFilaNome = null;

            if ($matricula) {
                $linha = $matricula->linha;
                $linhaNome = $linha?->nome;

                $matricula->update([
                    'status_vaga' => $motivo === 'CANCELADO_15_FALTAS' ? 'CANCELADA' : $motivo,
                    'data_fim' => Carbon::now()->toDateString(),
                ]);

                // RN-02: Verificar fila de espera para convocação da vaga liberada
                if ($matricula->linha_id) {
                    $proximoFila = FilaEspera::with('aluno')
                        ->where('linha_id', $matricula->linha_id)
                        ->where('ano_letivo', $anoLetivo)
                        ->where('status', 'AGUARDANDO')
                        ->orderBy('posicao', 'asc')
                        ->first();

                    if ($proximoFila && $proximoFila->aluno) {
                        $proximoFilaNome = $proximoFila->aluno->nome;
                    }
                }
            }

            // 2. Se o aluno estiver em fila de espera, cancela sua solicitação
            FilaEspera::where('aluno_id', $aluno->id)
                ->where('ano_letivo', $anoLetivo)
                ->where('status', 'AGUARDANDO')
                ->update(['status' => 'CANCELADO']);

            // 3. Atualizar status do aluno no prontuário
            $aluno->update([
                'status' => $motivo,
            ]);

            // 4. Se solicitado exclusão total, aplica soft-delete no cadastro permanente
            if ($excluirCadastro) {
                $aluno->delete();
            }

            $motivoLegivel = match ($motivo) {
                'DESISTENTE' => 'desistência do transporte',
                'TRANSFERIDO' => 'transferência escolar',
                'CANCELADO_15_FALTAS' => 'evasão escolar (15 faltas consecutivas - RN-03)',
                'INATIVO' => 'inativação cadastral',
                default => 'inativação',
            };

            $mensagem = "Matrícula do estudante {$aluno->nome} cancelada por {$motivoLegivel}. Vaga liberada no transporte escolar.";

            if ($proximoFilaNome && $linhaNome) {
                $mensagem .= " [RN-02] Vaga disponível na linha {$linhaNome}! O aluno {$proximoFilaNome} é o 1º da Fila de Espera para convocação.";
            }

            return [
                'aluno' => $aluno,
                'vaga_liberada' => (bool) $matricula,
                'proximo_fila' => $proximoFilaNome,
                'mensagem' => $mensagem,
            ];
        });
    }
}
