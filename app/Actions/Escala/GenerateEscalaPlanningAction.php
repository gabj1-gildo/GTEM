<?php

namespace App\Actions\Escala;

use App\Models\Escala;
use App\Models\Linha;
use App\Models\Monitor;
use App\Models\Motorista;
use App\Services\AuditService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class GenerateEscalaPlanningAction
{
    public function execute(array $params): array
    {
        return DB::transaction(function () use ($params) {
            $tipo = $params['tipo_planejamento'] ?? 'MENSAL';
            $ano = (int) ($params['ano'] ?? Carbon::now()->year);
            $mes = (int) ($params['mes'] ?? Carbon::now()->month);
            $pularFinaisSemana = $params['pular_finais_semana'] ?? true;
            $incluirSabados = $params['incluir_sabados_letivos'] ?? false;
            $autoSubstituir = $params['substituir_automaticamente'] ?? true;
            $monitorModo = $params['monitor_modo'] ?? 'MANTER_TITULAR';
            $monitorIdPadrao = !empty($params['monitor_id']) ? (int) $params['monitor_id'] : null;

            // Determina período de datas
            if ($tipo === 'MENSAL') {
                $inicio = Carbon::create($ano, $mes, 1)->startOfDay();
                $fim = $inicio->copy()->endOfMonth()->startOfDay();
            } elseif ($tipo === 'ANUAL') {
                $inicio = Carbon::create($ano, 1, 1)->startOfDay();
                $fim = Carbon::create($ano, 12, 31)->startOfDay();
            } else {
                $inicio = Carbon::parse($params['data_inicio'])->startOfDay();
                $fim = Carbon::parse($params['data_fim'])->startOfDay();
            }

            // Seleção de Linhas
            $queryLinhas = Linha::with(['veiculo', 'motoristaTitular', 'monitorTitular']);
            if (!empty($params['linhas_ids']) && is_array($params['linhas_ids'])) {
                $queryLinhas->whereIn('id', $params['linhas_ids']);
            }
            $linhas = $queryLinhas->get();

            // Mapeia quais motoristas são titulares em cada turno
            // Para NUNCA roubar o titular de outra linha que opera no mesmo turno
            $titularesPorTurno = [];
            foreach ($linhas as $l) {
                if ($l->motorista_titular_id) {
                    $t = $l->turno ?: 'MANHA';
                    $titularesPorTurno[$t][$l->motorista_titular_id] = $l->id;
                }
            }

            // Carrega motoristas ativos com seus afastamentos para checagem rápida em memória
            $todosMotoristas = Motorista::where('status', 'ATIVO')
                ->with('afastamentos')
                ->get();

            $totalDias = 0;
            $totalGeradas = 0;
            $totalTitulares = 0;
            $totalSubstitutos = 0;
            $totalPendentes = 0;
            $substituicoesRegistradas = [];

            $period = CarbonPeriod::create($inicio, $fim);

            foreach ($period as $date) {
                // Filtro de finais de semana
                if ($pularFinaisSemana) {
                    if ($date->isSunday()) {
                        continue;
                    }
                    if ($date->isSaturday() && !$incluirSabados) {
                        continue;
                    }
                }

                $totalDias++;
                $dataStr = $date->format('Y-m-d');
                $tipoDia = $date->isSaturday() ? 'SABADO_LETIVO' : 'DIA_UTIL';

                // Escalas já alocadas neste dia em linhas QUE NÃO ESTÃO sendo replanejadas agora
                $motoristasNoDia = [];
                $monitoresNoDia = [];

                $linhasIdsArray = $linhas->pluck('id')->all();
                $escalasExistentes = Escala::whereDate('data', $dataStr)
                    ->whereNotIn('linha_id', $linhasIdsArray)
                    ->get();

                foreach ($escalasExistentes as $e) {
                    $motoristasNoDia[$e->turno . '_' . $e->motorista_id] = $e->linha_id;
                    if ($e->monitor_id) {
                        $monitoresNoDia[$e->turno . '_' . $e->monitor_id] = $e->linha_id;
                    }
                }

                foreach ($linhas as $linha) {
                    $turno = $linha->turno ?: 'MANHA';
                    $titular = $linha->motoristaTitular;
                    $veiculoId = $linha->veiculo_id;

                    // Monitor: de acordo com a política escolhida (manter titular da linha, monitor específico, ou sem monitor)
                    if ($monitorModo === 'SEM_MONITOR') {
                        $monitorId = null;
                    } elseif ($monitorModo === 'ESPECIFICO' && $monitorIdPadrao) {
                        $monitorId = $monitorIdPadrao;
                    } else {
                        $monitorId = $linha->monitor_titular_id;
                    }

                    // Checa se monitor já está em outra linha no mesmo turno
                    if ($monitorId && isset($monitoresNoDia[$turno . '_' . $monitorId])) {
                        if ($monitoresNoDia[$turno . '_' . $monitorId] != $linha->id) {
                            $monitorId = null; // Evita conflito duplo de monitor no mesmo turno
                        }
                    }

                    $motoristaEscolhido = null;
                    $isSubstituto = false;
                    $motivoSubstituicao = null;
                    $status = 'CONFIRMADA';

                    // 1. Verifica se o titular está apto na data
                    $titularApto = false;
                    $impedimentoTitular = null;

                    if ($titular && $titular->status === 'ATIVO') {
                        $titularApto = true;

                        // RN-05: CNH Vencida
                        if ($titular->validade_cnh && Carbon::parse($titular->validade_cnh)->isBefore($date)) {
                            $titularApto = false;
                            $impedimentoTitular = "CNH do titular ({$titular->nome}) vencida em " . Carbon::parse($titular->validade_cnh)->format('d/m/Y');
                        }

                        // RN-05: Curso Transporte Escolar Vencido
                        if ($titularApto && $titular->validade_curso_transporte_escolar && Carbon::parse($titular->validade_curso_transporte_escolar)->isBefore($date)) {
                            $titularApto = false;
                            $impedimentoTitular = "Curso de Transp. Escolar do titular vencido em " . Carbon::parse($titular->validade_curso_transporte_escolar)->format('d/m/Y');
                        }

                        // Afastamento / Férias
                        if ($titularApto) {
                            $afastamentoAtivo = $titular->afastamentos->first(function ($af) use ($date) {
                                return $date->between(Carbon::parse($af->data_inicio), Carbon::parse($af->data_fim));
                            });

                            if ($afastamentoAtivo) {
                                $titularApto = false;
                                $impedimentoTitular = "Titular em {$afastamentoAtivo->tipo} de " . Carbon::parse($afastamentoAtivo->data_inicio)->format('d/m') . " a " . Carbon::parse($afastamentoAtivo->data_fim)->format('d/m');
                            }
                        }

                        // RN-10: Conflito de horário no mesmo turno neste dia
                        if ($titularApto && isset($motoristasNoDia[$turno . '_' . $titular->id])) {
                            if ($motoristasNoDia[$turno . '_' . $titular->id] != $linha->id) {
                                $titularApto = false;
                                $impedimentoTitular = "Titular já escalado no turno {$turno} em outra rota";
                            }
                        }
                    } else {
                        $impedimentoTitular = $titular ? "Titular inativo" : "Linha sem motorista titular definido";
                    }

                    // 2. Se titular estiver apto, escala o titular
                    if ($titularApto && $titular) {
                        $motoristaEscolhido = $titular;
                        $isSubstituto = false;
                        $totalTitulares++;
                    } else {
                        // 3. Titular impedido: busca substituto disponível
                        $isSubstituto = true;
                        $substitutoEncontrado = null;

                        if ($autoSubstituir) {
                            foreach ($todosMotoristas as $cand) {
                                if ($titular && $cand->id === $titular->id) continue;

                                // REGRA ANTI-CASCATA: NUNCA roubar o titular de outra linha que roda no mesmo turno!
                                if (isset($titularesPorTurno[$turno][$cand->id]) && $titularesPorTurno[$turno][$cand->id] != $linha->id) {
                                    continue;
                                }

                                // Valida CNH do candidato
                                if ($cand->validade_cnh && Carbon::parse($cand->validade_cnh)->isBefore($date)) continue;

                                // Valida Cursos
                                if ($cand->validade_curso_transporte_escolar && Carbon::parse($cand->validade_curso_transporte_escolar)->isBefore($date)) continue;

                                // Valida afastamento
                                $candAfastado = $cand->afastamentos->contains(function ($af) use ($date) {
                                    return $date->between(Carbon::parse($af->data_inicio), Carbon::parse($af->data_fim));
                                });
                                if ($candAfastado) continue;

                                // Valida conflito de turno no dia
                                if (isset($motoristasNoDia[$turno . '_' . $cand->id])) continue;

                                $substitutoEncontrado = $cand;
                                break;
                            }
                        }

                        if ($substitutoEncontrado) {
                            $motoristaEscolhido = $substitutoEncontrado;
                            $motivoSubstituicao = "Substituição automática: {$impedimentoTitular}";
                            $status = 'CONFIRMADA';
                            $totalSubstitutos++;

                            $substituicoesRegistradas[] = [
                                'data' => $dataStr,
                                'linha' => $linha->nome,
                                'titular' => $titular?->nome ?? 'Nenhum',
                                'substituto' => $substitutoEncontrado->nome,
                                'motivo' => $impedimentoTitular,
                            ];
                        } else {
                            // Não há substituto reserva vago para esse turno
                            $motoristaEscolhido = $titular ?: $todosMotoristas->first();
                            $motivoSubstituicao = "Pendente de substituto: {$impedimentoTitular}";
                            $status = 'PENDENTE_SUBSTITUTO';
                            $totalPendentes++;
                        }
                    }

                    if (!$motoristaEscolhido && $todosMotoristas->isNotEmpty()) {
                        $motoristaEscolhido = $todosMotoristas->first();
                    }

                    if (!$motoristaEscolhido) {
                        continue;
                    }

                    // Persiste ou atualiza a escala daquele dia, linha e turno
                    $escala = Escala::updateOrCreate(
                        [
                            'data' => $dataStr,
                            'linha_id' => $linha->id,
                            'turno' => $turno,
                        ],
                        [
                            'veiculo_id' => $veiculoId ?: (\App\Models\Veiculo::first()?->id ?? 1),
                            'motorista_id' => $motoristaEscolhido->id,
                            'is_substituto' => $isSubstituto,
                            'motorista_titular_id' => $titular?->id,
                            'motivo_substituicao' => $motivoSubstituicao,
                            'monitor_id' => $monitorId,
                            'tipo_dia' => $tipoDia,
                            'status' => $status,
                        ]
                    );

                    // Registra em memória para evitar conflito com as próximas linhas do mesmo turno
                    $motoristasNoDia[$turno . '_' . $motoristaEscolhido->id] = $linha->id;
                    if ($monitorId) {
                        $monitoresNoDia[$turno . '_' . $monitorId] = $linha->id;
                    }

                    $totalGeradas++;
                }
            }

            AuditService::log(
                'escalas',
                'planejamento_lote',
                null,
                "Planejamento {$tipo} de escalas gerado: {$totalGeradas} escalas em {$totalDias} dias operacionais ({$totalSubstitutos} substituições automáticas).",
                null,
                [
                    'tipo' => $tipo,
                    'ano' => $ano,
                    'mes' => $mes,
                    'total_geradas' => $totalGeradas,
                    'substituicoes' => count($substituicoesRegistradas),
                ]
            );

            return [
                'total_dias' => $totalDias,
                'total_geradas' => $totalGeradas,
                'total_titulares' => $totalTitulares,
                'total_substitutos' => $totalSubstitutos,
                'total_pendentes' => $totalPendentes,
                'substituicoes' => array_slice($substituicoesRegistradas, 0, 15),
            ];
        });
    }
}
