<?php

namespace App\Actions\Attendance;

use App\Models\FilaEspera;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\RegistroFrequencia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RecordAttendanceAction
{
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $dataChamada = $data['data'] ?? Carbon::today()->toDateString();
            $presencas = $data['presencas'] ?? [];

            $registrados = 0;
            $evasoesDetectadas = [];
            $vagasRemanejadas = [];

            foreach ($presencas as $item) {
                $matriculaId = $item['matricula_id'];
                $presente = (bool) $item['presente'];
                $justificativa = !empty($item['justificativa']) ? trim($item['justificativa']) : null;

                RegistroFrequencia::updateOrCreate(
                    [
                        'matricula_transporte_id' => $matriculaId,
                        'data' => $dataChamada,
                    ],
                    [
                        'presente' => $presente,
                        'justificativa' => $justificativa,
                    ]
                );

                $registrados++;

                // RN-03: Verificação de 15 faltas consecutivas sem justificativa
                if (!$presente && empty($justificativa)) {
                    $matricula = MatriculaTransporte::with(['aluno', 'linha'])->find($matriculaId);
                    if ($matricula && $matricula->status_vaga === 'ATIVA') {
                        $faltasConsecutivas = $matricula->faltas_consecutivas;

                        if ($faltasConsecutivas >= 15) {
                            // Bloqueio pessimista da linha antes de cancelar vaga e promover suplente (RN-01 / RN-02)
                            Linha::query()->whereKey($matricula->linha_id)->lockForUpdate()->first();

                            // Cancela vaga por evasão (RN-03)
                            $matricula->update([
                                'status_vaga' => 'CANCELADA',
                                'data_fim' => Carbon::now()->toDateString(),
                            ]);

                            $matricula->aluno->update([
                                'status' => 'CANCELADO_15_FALTAS',
                            ]);

                            $evasoesDetectadas[] = [
                                'aluno_nome' => $matricula->aluno->nome,
                                'linha_nome' => $matricula->linha->nome,
                                'faltas' => $faltasConsecutivas,
                            ];

                            // Remaneja automaticamente para o 1º da fila de espera (RN-02)
                            $candidatoFila = FilaEspera::where('linha_id', $matricula->linha_id)
                                ->where('status', 'AGUARDANDO')
                                ->orderBy('posicao')
                                ->lockForUpdate()
                                ->first();

                            if ($candidatoFila) {
                                $anoLetivo = date('Y');
                                $total = MatriculaTransporte::where('ano_letivo', $anoLetivo)->count() + 1;
                                $numTermo = str_pad((string) $total, 3, '0', STR_PAD_LEFT) . '/' . $anoLetivo;

                                MatriculaTransporte::create([
                                    'aluno_id' => $candidatoFila->aluno_id,
                                    'linha_id' => $candidatoFila->linha_id,
                                    'escola_id' => $candidatoFila->escola_id,
                                    'ano_letivo' => (int) $anoLetivo,
                                    'numero_termo_anual' => $numTermo,
                                    'turno' => $candidatoFila->turno,
                                    'status_vaga' => 'ATIVA',
                                    'data_inicio' => Carbon::now()->toDateString(),
                                ]);

                                $candidatoFila->update([
                                    'status' => 'ATENDIDO',
                                    'data_atendimento' => Carbon::now(),
                                ]);

                                $candidatoFila->aluno->update([
                                    'status' => 'ATIVO',
                                ]);

                                $vagasRemanejadas[] = [
                                    'aluno_promovido' => $candidatoFila->aluno->nome,
                                    'posicao_anterior' => $candidatoFila->posicao,
                                    'linha_nome' => $matricula->linha->nome,
                                ];
                            }
                        }
                    }
                }
            }

            return [
                'sucesso' => true,
                'total_registrados' => $registrados,
                'evasoes' => $evasoesDetectadas,
                'remanejamentos' => $vagasRemanejadas,
            ];
        });
    }
}
