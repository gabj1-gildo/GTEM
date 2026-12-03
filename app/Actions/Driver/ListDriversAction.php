<?php

namespace App\Actions\Driver;

use App\Models\Escala;
use App\Models\Linha;
use App\Models\Monitor;
use App\Models\Motorista;
use App\Models\Veiculo;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ListDriversAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $categoriaCnh = $request->input('categoria_cnh');
        $statusCnh = $request->input('status_cnh');

        $query = Motorista::with([
            'user:id,name,email,motorista_id',
            'linhas' => function ($q) {
                $q->select('id', 'nome', 'motorista_titular_id');
            },
        ]);

        if (!empty($search)) {
            $cleanedDigits = preg_replace('/\D/', '', $search);
            $query->where(function ($q) use ($search, $cleanedDigits) {
                $q->where('nome', 'ilike', "%{$search}%")
                  ->orWhere('cpf', 'ilike', "%{$search}%")
                  ->orWhere('matricula_funcional', 'ilike', "%{$search}%")
                  ->orWhere('numero_cnh', 'ilike', "%{$search}%");

                if (!empty($cleanedDigits) && strlen($cleanedDigits) >= 3) {
                    $q->orWhere('cpf', 'ilike', "%{$cleanedDigits}%");
                }
            });
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        if (!empty($categoriaCnh)) {
            $query->where('categoria_cnh', $categoriaCnh);
        }

        $hoje = Carbon::today();

        if (!empty($statusCnh)) {
            if ($statusCnh === 'VENCIDA') {
                $query->whereDate('validade_cnh', '<', $hoje);
            } elseif ($statusCnh === 'CRITICO') {
                $query->whereDate('validade_cnh', '>=', $hoje)
                      ->whereDate('validade_cnh', '<=', $hoje->copy()->addDays(30));
            } elseif ($statusCnh === 'ALERTA') {
                $query->whereDate('validade_cnh', '>', $hoje->copy()->addDays(30))
                      ->whereDate('validade_cnh', '<=', $hoje->copy()->addDays(60));
            } elseif ($statusCnh === 'REGULAR') {
                $query->whereDate('validade_cnh', '>', $hoje->copy()->addDays(60));
            }
        }

        $drivers = $query->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        // Enriquecer coleção com cálculo do radar preventivo
        $drivers->getCollection()->transform(function ($driver) use ($hoje) {
            $valCnh = Carbon::parse($driver->validade_cnh);
            $diasCnh = $hoje->diffInDays($valCnh, false);

            if ($diasCnh < 0) {
                $statusCnhCalc = 'VENCIDA';
            } elseif ($diasCnh <= 30) {
                $statusCnhCalc = 'CRITICO';
            } elseif ($diasCnh <= 60) {
                $statusCnhCalc = 'ALERTA';
            } else {
                $statusCnhCalc = 'REGULAR';
            }

            $driver->dias_cnh = $diasCnh;
            $driver->status_cnh = $statusCnhCalc;

            if ($driver->validade_curso_transporte_escolar) {
                $valCurso = Carbon::parse($driver->validade_curso_transporte_escolar);
                $diasCurso = $hoje->diffInDays($valCurso, false);
                $driver->dias_curso_transporte = $diasCurso;
                $driver->status_curso = $diasCurso < 0 ? 'VENCIDO' : ($diasCurso <= 60 ? 'ALERTA' : 'REGULAR');
            } else {
                $driver->dias_curso_transporte = null;
                $driver->status_curso = 'PENDENTE';
            }

            return $driver;
        });

        // KPIs Globais e Radar de Alertas Preventivos (com cache de 60s)
        $kpiData = \Illuminate\Support\Facades\Cache::remember('drivers_page_kpis_and_radar', 60, function () use ($hoje) {
            $counts = Motorista::selectRaw("
                COUNT(*) as total,
                COUNT(CASE WHEN status = 'ATIVO' THEN 1 END) as ativos,
                COUNT(CASE WHEN validade_cnh < ? THEN 1 END) as vencidas,
                COUNT(CASE WHEN validade_cnh >= ? AND validade_cnh <= ? THEN 1 END) as criticas,
                COUNT(CASE WHEN validade_cnh > ? AND validade_cnh <= ? THEN 1 END) as alerta
            ", [
                $hoje->toDateString(),
                $hoje->toDateString(),
                $hoje->copy()->addDays(30)->toDateString(),
                $hoje->copy()->addDays(30)->toDateString(),
                $hoje->copy()->addDays(60)->toDateString(),
            ])->first();

            $totalMonitores = Monitor::where('status', 'ATIVO')->count();
            $linhasSemMotorista = Linha::whereNull('motorista_titular_id')->count();

            $radarAlertas = Motorista::where('status', 'ATIVO')
                ->where(function ($q) use ($hoje) {
                    $q->whereDate('validade_cnh', '<=', $hoje->copy()->addDays(60))
                      ->orWhereDate('validade_curso_transporte_escolar', '<=', $hoje->copy()->addDays(60))
                      ->orWhereNull('validade_curso_transporte_escolar');
                })
                ->get()
                ->map(function ($d) use ($hoje) {
                    $valCnh = $d->validade_cnh ? Carbon::parse($d->validade_cnh) : null;
                    $diasCnh = $valCnh ? (int) $hoje->diffInDays($valCnh, false) : 0;

                    if ($diasCnh < 0) {
                        $statusCnh = 'VENCIDA';
                    } elseif ($diasCnh <= 30) {
                        $statusCnh = 'CRITICO';
                    } elseif ($diasCnh <= 60) {
                        $statusCnh = 'ALERTA';
                    } else {
                        $statusCnh = 'REGULAR';
                    }

                    $diasCurso = null;
                    if ($d->validade_curso_transporte_escolar) {
                        $valCurso = Carbon::parse($d->validade_curso_transporte_escolar);
                        $diasCurso = (int) $hoje->diffInDays($valCurso, false);
                        if ($diasCurso < 0) {
                            $statusCurso = 'VENCIDO';
                        } elseif ($diasCurso <= 30) {
                            $statusCurso = 'CRITICO';
                        } elseif ($diasCurso <= 60) {
                            $statusCurso = 'ALERTA';
                        } else {
                            $statusCurso = 'REGULAR';
                        }
                    } else {
                        $statusCurso = 'PENDENTE';
                    }

                    // Determinar alerta principal com pontuação de severidade
                    if ($statusCnh === 'VENCIDA') {
                        $alertaPrincipal = [
                            'tipo' => 'CNH',
                            'texto' => 'CNH Vencida',
                            'severidade' => 'danger',
                            'prioridade' => 100,
                        ];
                    } elseif ($statusCurso === 'VENCIDO') {
                        $alertaPrincipal = [
                            'tipo' => 'CURSO',
                            'texto' => 'Curso DETRAN Vencido',
                            'severidade' => 'danger',
                            'prioridade' => 90,
                        ];
                    } elseif ($statusCnh === 'CRITICO') {
                        $alertaPrincipal = [
                            'tipo' => 'CNH',
                            'texto' => "CNH vence em {$diasCnh}d",
                            'severidade' => 'danger',
                            'prioridade' => 80 - min(30, max(0, $diasCnh)),
                        ];
                    } elseif ($statusCurso === 'CRITICO') {
                        $alertaPrincipal = [
                            'tipo' => 'CURSO',
                            'texto' => "Curso vence em {$diasCurso}d",
                            'severidade' => 'danger',
                            'prioridade' => 70 - min(30, max(0, (int)$diasCurso)),
                        ];
                    } elseif ($statusCnh === 'ALERTA') {
                        $alertaPrincipal = [
                            'tipo' => 'CNH',
                            'texto' => "CNH vence em {$diasCnh}d",
                            'severidade' => 'warning',
                            'prioridade' => 60 - min(60, max(0, $diasCnh)),
                        ];
                    } elseif ($statusCurso === 'ALERTA') {
                        $alertaPrincipal = [
                            'tipo' => 'CURSO',
                            'texto' => "Curso vence em {$diasCurso}d",
                            'severidade' => 'warning',
                            'prioridade' => 50 - min(60, max(0, (int)$diasCurso)),
                        ];
                    } else {
                        $alertaPrincipal = [
                            'tipo' => 'CURSO',
                            'texto' => 'Curso Não Informado',
                            'severidade' => 'warning',
                            'prioridade' => 40,
                        ];
                    }

                    return [
                        'id' => $d->id,
                        'nome' => $d->nome,
                        'cpf' => $d->cpf,
                        'categoria_cnh' => $d->categoria_cnh,
                        'validade_cnh' => $d->validade_cnh?->format('Y-m-d'),
                        'dias_cnh' => $diasCnh,
                        'status_cnh' => $statusCnh,
                        'curso_escolar' => $d->validade_curso_transporte_escolar?->format('d/m/Y') ?? 'NÃO INFORMADO',
                        'dias_curso' => $diasCurso,
                        'status_curso' => $statusCurso,
                        'alerta_principal' => $alertaPrincipal,
                    ];
                })
                ->sortByDesc(fn ($item) => $item['alerta_principal']['prioridade'])
                ->values()
                ->take(6)
                ->toArray();

            return [
                'total_motoristas' => (int) ($counts->total ?? 0),
                'motoristas_ativos' => (int) ($counts->ativos ?? 0),
                'cnh_vencidas' => (int) ($counts->vencidas ?? 0),
                'cnh_criticas' => (int) ($counts->criticas ?? 0),
                'cnh_alerta' => (int) ($counts->alerta ?? 0),
                'total_monitores' => $totalMonitores,
                'linhas_sem_motorista' => $linhasSemMotorista,
                'radar_alertas' => $radarAlertas,
            ];
        });

        $totalMotoristas = $kpiData['total_motoristas'];
        $motoristasAtivos = $kpiData['motoristas_ativos'];
        $cnhVencidas = $kpiData['cnh_vencidas'];
        $cnhCriticas = $kpiData['cnh_criticas'];
        $cnhAlerta = $kpiData['cnh_alerta'];
        $totalMonitores = $kpiData['total_monitores'];
        $linhasSemMotorista = $kpiData['linhas_sem_motorista'];
        $radarAlertas = $kpiData['radar_alertas'];

        // Opções para modais, usuários e aba unificada de Monitores (com cache de 60s)
        $extraData = \Illuminate\Support\Facades\Cache::remember('drivers_page_extra_data_arr', 60, function () {
            return [
                'monitores' => Monitor::with([
                    'user:id,name,email,monitor_id',
                    'linhas:id,nome,monitor_titular_id',
                ])->orderBy('nome')->get(['id', 'nome', 'cpf', 'matricula_funcional', 'telefone', 'status'])->toArray(),
                'linhas' => Linha::orderBy('nome')->get(['id', 'nome', 'turno', 'veiculo_id', 'motorista_titular_id'])->toArray(),
                'veiculos' => Veiculo::where('status', 'OPERACIONAL')->orderBy('placa')->get(['id', 'placa', 'modelo', 'tipo'])->toArray(),
                'usuarios_motoristas' => \App\Models\User::where('role', 'motorista')
                    ->orderBy('name')
                    ->get(['id', 'name', 'email', 'motorista_id'])
                    ->toArray(),
                'usuarios_monitores' => \App\Models\User::where('role', 'monitor')
                    ->orderBy('name')
                    ->get(['id', 'name', 'email', 'monitor_id'])
                    ->toArray(),
                'escalas_recentes' => Escala::with(['linha', 'veiculo', 'motorista', 'monitor'])
                    ->orderBy('data', 'desc')
                    ->take(10)
                    ->get()
                    ->toArray(),
            ];
        });

        $monitoresOptions = $extraData['monitores'];
        $linhasOptions = $extraData['linhas'];
        $veiculosOptions = $extraData['veiculos'];
        $usuariosMotoristas = $extraData['usuarios_motoristas'];
        $usuariosMonitores = $extraData['usuarios_monitores'];
        $escalasRecentes = $extraData['escalas_recentes'];

        return [
            'drivers' => $drivers,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'categoria_cnh' => $categoriaCnh,
                'status_cnh' => $statusCnh,
            ],
            'stats' => [
                'total_motoristas' => $totalMotoristas,
                'motoristas_ativos' => $motoristasAtivos,
                'cnh_vencidas' => $cnhVencidas,
                'cnh_criticas' => $cnhCriticas,
                'cnh_alerta' => $cnhAlerta,
                'total_monitores' => $totalMonitores,
                'linhas_sem_motorista' => $linhasSemMotorista,
            ],
            'radarAlertas' => $radarAlertas,
            'options' => [
                'monitores' => $monitoresOptions,
                'linhas' => $linhasOptions,
                'veiculos' => $veiculosOptions,
                'usuarios_motoristas' => $usuariosMotoristas,
                'usuarios_monitores' => $usuariosMonitores,
            ],
            'escalasRecentes' => $escalasRecentes,
        ];
    }
}
