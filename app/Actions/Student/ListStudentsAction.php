<?php

namespace App\Actions\Student;

use App\Models\Aluno;
use App\Models\Escola;
use App\Models\FilaEspera;
use App\Models\Linha;
use Illuminate\Http\Request;

class ListStudentsAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $linhaId = $request->input('linha_id');
        $escolaId = $request->input('escola_id');
        $status = $request->input('status');
        $statusTermo = $request->input('status_termo');
        $zona = $request->input('zona');
        $anoLetivoInput = $request->input('ano_letivo');
        $user = $request->user();
        $isRestrictedOperator = $user && $user->isOperadorRota();
        $linkedLinhaIds = $user?->getLinkedLinhaIds();

        if ($isRestrictedOperator) {
            $statusTermo = null;
        }

        // Determina o ano letivo: 'TODOS' ou ano numérico (padrão: sessão ou ativo)
        $anoLetivo = $anoLetivoInput === 'TODOS'
            ? 'TODOS'
            : (int) ($anoLetivoInput ?: session('ano_letivo_selecionado') ?: 2026);

        $query = Aluno::query()->with([
            'responsavel',
            'matriculasTransporte' => function ($q) {
                $q->orderBy('ano_letivo', 'desc')->with(['linha.veiculo', 'escola', 'termoRecebidoPor:id,name']);
            },
        ]);

        // Restrição de escopo operacional (motorista e monitor visualizam apenas alunos em suas linhas)
        if ($linkedLinhaIds !== null) {
            $query->whereHas('matriculasTransporte', function ($mq) use ($linkedLinhaIds) {
                $mq->whereIn('linha_id', $linkedLinhaIds);
            });
        }

        // 1. Filtragem por Ano Letivo:
        // Apenas exibe alunos que possuem matrícula ou fila de espera no ano selecionado
        if ($anoLetivo !== 'TODOS') {
            $query->where(function ($q) use ($anoLetivo) {
                $q->whereHas('matriculasTransporte', function ($mq) use ($anoLetivo) {
                    $mq->where('ano_letivo', $anoLetivo);
                })->orWhereHas('filasEspera', function ($fq) use ($anoLetivo) {
                    $fq->where('ano_letivo', $anoLetivo);
                });
            });
        }

        // 2. Busca textual (operadores de rota não pesquisam por CPF ou código familiar)
        if (!empty($search)) {
            if ($isRestrictedOperator) {
                $query->where(function ($q) use ($search) {
                    $q->where('nome', 'ilike', "%{$search}%")
                      ->orWhereHas('responsavel', function ($rq) use ($search) {
                          $rq->where('nome', 'ilike', "%{$search}%")
                             ->orWhere('bairro_comunidade', 'ilike', "%{$search}%");
                      });
                });
            } else {
                $cleanedDigits = preg_replace('/\D/', '', $search);
                $query->where(function ($q) use ($search, $cleanedDigits) {
                    $q->where('nome', 'ilike', "%{$search}%")
                      ->orWhere('cpf', 'ilike', "%{$search}%")
                      ->orWhere('matricula_escolar', 'ilike', "%{$search}%")
                      ->orWhereHas('matriculasTransporte', function ($mq) use ($search) {
                          $mq->where('identificador_matricula', 'ilike', "%{$search}%");
                      })
                      ->orWhereHas('responsavel', function ($rq) use ($search, $cleanedDigits) {
                          $rq->where('nome', 'ilike', "%{$search}%")
                             ->orWhere('bairro_comunidade', 'ilike', "%{$search}%")
                             ->orWhere('codigo_acesso', 'ilike', "%{$search}%")
                             ->orWhere('cpf', 'ilike', "%{$search}%");

                          if (!empty($cleanedDigits) && strlen($cleanedDigits) >= 3) {
                              $rq->orWhere('cpf', 'ilike', "%{$cleanedDigits}%");
                          }
                      });

                    if (!empty($cleanedDigits) && strlen($cleanedDigits) >= 3) {
                        $q->orWhere('cpf', 'ilike', "%{$cleanedDigits}%");
                    }
                });
            }
        }

        // 3. Filtro por Linha
        if (!empty($linhaId)) {
            $query->whereHas('matriculasTransporte', function ($mq) use ($linhaId, $anoLetivo) {
                $mq->where('linha_id', $linhaId);
                if ($anoLetivo !== 'TODOS') {
                    $mq->where('ano_letivo', $anoLetivo)->where('status_vaga', 'ATIVA');
                }
            });
        }

        // 4. Filtro por Escola
        if (!empty($escolaId)) {
            $query->whereHas('matriculasTransporte', function ($mq) use ($escolaId, $anoLetivo) {
                $mq->where('escola_id', $escolaId);
                if ($anoLetivo !== 'TODOS') {
                    $mq->where('ano_letivo', $anoLetivo)->where('status_vaga', 'ATIVA');
                }
            });
        }

        // 5. Filtro por Status
        if (!empty($status)) {
            if ($status === 'ATIVO' && $anoLetivo !== 'TODOS') {
                $query->whereHas('matriculasTransporte', fn ($mq) => $mq->where('ano_letivo', $anoLetivo)->where('status_vaga', 'ATIVA'));
            } elseif ($status === 'EM_ESPERA' && $anoLetivo !== 'TODOS') {
                $query->whereHas('filasEspera', fn ($fq) => $fq->where('ano_letivo', $anoLetivo)->where('status', 'AGUARDANDO'));
            } else {
                $query->where('status', $status);
            }
        }

        // 6. Filtro por Zona
        if (!empty($zona)) {
            $query->whereHas('responsavel', function ($rq) use ($zona) {
                $rq->where('zona', $zona);
            });
        }

        // 7. Filtro por Situação do Termo Assinado (ASSINADO ou PENDENTE)
        if (!empty($statusTermo)) {
            $query->whereHas('matriculasTransporte', function ($mq) use ($statusTermo, $anoLetivo) {
                if ($anoLetivo !== 'TODOS') {
                    $mq->where('ano_letivo', $anoLetivo)->where('status_vaga', 'ATIVA');
                } else {
                    $mq->where('status_vaga', 'ATIVA');
                }

                if ($statusTermo === 'ASSINADO') {
                    $mq->whereNotNull('termo_assinado_path');
                } elseif ($statusTermo === 'PENDENTE') {
                    $mq->whereNull('termo_assinado_path');
                }
            });
        }

        $students = $query->orderBy('nome', 'asc')->paginate(15)->withQueryString();

        // Vincula a 'matriculaAtiva' de cada aluno conforme o Ano Letivo em exibição
        $students->through(function ($student) use ($anoLetivo, $isRestrictedOperator) {
            if ($anoLetivo !== 'TODOS') {
                $matricula = $student->matriculasTransporte->first(fn ($m) => $m->ano_letivo == $anoLetivo && $m->status_vaga === 'ATIVA')
                    ?? $student->matriculasTransporte->first(fn ($m) => $m->ano_letivo == $anoLetivo);
            } else {
                $matricula = $student->matriculasTransporte->firstWhere('status_vaga', 'ATIVA')
                    ?? $student->matriculasTransporte->first();
            }

            // Minimização estrita de dados (LGPD) para motoristas e monitores: apenas dados essenciais de embarque
            if ($isRestrictedOperator) {
                return [
                    'id' => $student->id,
                    'responsavel_id' => $student->responsavel_id,
                    'nome' => $student->nome,
                    'cpf' => null,
                    'data_nascimento' => '',
                    'matricula_escolar' => null,
                    'cor_raca' => null,
                    'necessidades_especiais' => (bool) $student->necessidades_especiais,
                    'detalhes_medicos' => null,
                    'status' => $student->status,
                    'responsavel' => $student->responsavel ? [
                        'id' => $student->responsavel->id,
                        'nome' => $student->responsavel->nome,
                        'cpf' => null,
                        'telefone_principal' => $student->responsavel->telefone_principal,
                        'endereco_residencial' => '',
                        'bairro_comunidade' => $student->responsavel->bairro_comunidade,
                        'zona' => $student->responsavel->zona,
                    ] : null,
                    'matricula_ativa' => $matricula ? [
                        'id' => $matricula->id,
                        'aluno_id' => $matricula->aluno_id,
                        'linha_id' => $matricula->linha_id,
                        'escola_id' => $matricula->escola_id,
                        'ano_letivo' => $matricula->ano_letivo,
                        'numero_termo_anual' => '',
                        'identificador_matricula' => null,
                        'turno' => $matricula->turno,
                        'serie' => $matricula->serie,
                        'ponto_embarque' => $matricula->ponto_embarque,
                        'status_vaga' => $matricula->status_vaga,
                        'data_inicio' => '',
                        'termo_assinado_path' => null,
                        'faltas_consecutivas' => $matricula->faltas_consecutivas ?? 0,
                        'linha' => $matricula->linha ? [
                            'id' => $matricula->linha->id,
                            'nome' => $matricula->linha->nome,
                            'tipo_itinerario' => $matricula->linha->tipo_itinerario,
                        ] : null,
                        'escola' => $matricula->escola ? [
                            'id' => $matricula->escola->id,
                            'nome' => $matricula->escola->nome,
                            'rede' => $matricula->escola->rede,
                        ] : null,
                    ] : null,
                ];
            }

            $student->setRelation('matriculaAtiva', $matricula);
            $student->setRelation('matricula_ativa', $matricula);

            return $student;
        });

        // Estatísticas para o Grid Superior no Ano Letivo Selecionado (com escopo operacional e cache de 60s)
        $statsCacheKey = "students_stats_{$anoLetivo}_" . ($linkedLinhaIds ? implode('_', $linkedLinhaIds) : 'all');
        $stats = \Illuminate\Support\Facades\Cache::remember($statsCacheKey, 60, function () use ($anoLetivo, $linkedLinhaIds) {
            $totalQuery = Aluno::query();
            $ativosQuery = \App\Models\MatriculaTransporte::query();
            $filaQuery = FilaEspera::query();
            $pcdQuery = Aluno::where('necessidades_especiais', true);

            if ($linkedLinhaIds !== null) {
                $totalQuery->whereHas('matriculasTransporte', fn ($mq) => $mq->whereIn('linha_id', $linkedLinhaIds));
                $ativosQuery->whereIn('linha_id', $linkedLinhaIds);
                $filaQuery->whereIn('linha_id', $linkedLinhaIds);
                $pcdQuery->whereHas('matriculasTransporte', fn ($mq) => $mq->whereIn('linha_id', $linkedLinhaIds));
            }

            if ($anoLetivo !== 'TODOS') {
                $totalQuery->where(function ($q) use ($anoLetivo) {
                    $q->whereHas('matriculasTransporte', fn ($mq) => $mq->where('ano_letivo', $anoLetivo))
                      ->orWhereHas('filasEspera', fn ($fq) => $fq->where('ano_letivo', $anoLetivo));
                });
                $ativos = $ativosQuery->where('ano_letivo', $anoLetivo)->where('status_vaga', 'ATIVA')->distinct('aluno_id')->count('aluno_id');
                $filaEspera = $filaQuery->where('ano_letivo', $anoLetivo)->where('status', 'AGUARDANDO')->count();
                $pcd = $pcdQuery->whereHas('matriculasTransporte', fn ($mq) => $mq->where('ano_letivo', $anoLetivo))->count();
            } else {
                $ativos = $ativosQuery->where('status_vaga', 'ATIVA')->distinct('aluno_id')->count('aluno_id');
                $filaEspera = $filaQuery->where('status', 'AGUARDANDO')->count();
                $pcd = $pcdQuery->count();
            }
            $total = $totalQuery->count();

            return [
                'total' => $total,
                'ativos' => $ativos,
                'fila_espera' => $filaEspera,
                'pcd' => $pcd,
                'ano_letivo' => is_numeric($anoLetivo) ? (int) $anoLetivo : null,
            ];
        });

        // Linhas, Escolas, Bairros e Anos Letivos para os filtros e cadastro do aluno (cache de 60s)
        $targetAno = is_numeric($anoLetivo) ? (int) $anoLetivo : 2026;
        $optionsCacheKey = "students_page_options_arr_{$targetAno}_" . ($linkedLinhaIds ? implode('_', $linkedLinhaIds) : 'all');
        $options = \Illuminate\Support\Facades\Cache::remember($optionsCacheKey, 60, function () use ($linkedLinhaIds, $targetAno) {
            $linhasQuery = Linha::where('ano_letivo', $targetAno)
                ->with(['veiculo:id,capacidade_passageiros'])
                ->withCount(['matriculasTransporte as alunos_matriculados' => function ($q) use ($targetAno) {
                    $q->where('ano_letivo', $targetAno)->where('status_vaga', 'ATIVA');
                }])
                ->orderBy('nome');

            if ($linkedLinhaIds !== null) {
                $linhasQuery->whereIn('id', $linkedLinhaIds);
            }

            $linhasData = $linhasQuery->get()->map(function ($l) {
                $capacidade = $l->veiculo?->capacidade_passageiros ?? 30;
                $ocupados = (int) $l->alunos_matriculados;
                $vagasRestantes = max(0, $capacidade - $ocupados);
                $isLotada = $ocupados >= $capacidade;

                return [
                    'id' => $l->id,
                    'nome' => $l->nome,
                    'tipo_itinerario' => $l->tipo_itinerario,
                    'capacidade' => $capacidade,
                    'alunos_matriculados' => $ocupados,
                    'vagas_restantes' => $vagasRestantes,
                    'is_lotada' => $isLotada,
                ];
            })->toArray();

            return [
                'linhas' => $linhasData,
                'escolas' => Escola::select('id', 'nome', 'rede', 'turnos_disponiveis', 'series_disponiveis')->orderBy('nome')->get()->toArray(),
                'bairros' => \App\Models\BairroComunidade::select('id', 'nome', 'zona')->orderBy('nome')->get()->toArray(),
                'anos_letivos' => \App\Models\AnoLetivo::orderBy('ano', 'desc')->get(['id', 'ano', 'nome', 'ativo', 'status'])->toArray(),
            ];
        });

        return [
            'students' => $students,
            'filters' => [
                'search' => $search,
                'linha_id' => $linhaId,
                'escola_id' => $escolaId,
                'status' => $status,
                'status_termo' => $statusTermo,
                'zona' => $zona,
                'ano_letivo' => $anoLetivo,
            ],
            'stats' => $stats,
            'options' => $options,
        ];
    }
}
