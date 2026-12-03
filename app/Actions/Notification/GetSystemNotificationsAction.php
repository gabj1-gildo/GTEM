<?php

namespace App\Actions\Notification;

use App\Models\MatriculaTransporte;
use App\Models\Motorista;
use App\Models\OrdemManutencao;
use App\Models\SolicitacaoRematricula;
use App\Models\User;
use App\Models\Veiculo;
use Carbon\Carbon;

class GetSystemNotificationsAction
{
    /**
     * Coleta notificações e alertas operacionais em tempo real para a TopBar,
     * respeitando rigorosamente o papel (role) e o escopo de escala do usuário.
     *
     * @return array{unread_count: int, items: array}
     */
    public function execute(?User $user = null): array
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return ['unread_count' => 0, 'items' => []];
        }

        $hoje = Carbon::today();
        $notifications = [];

        $isAdminOrAtendente = $user->isAdmin() || $user->isAtendente();
        $isGestorFrota = $user->isGestorFrota();
        $isMotorista = $user->isMotorista();
        $isMonitor = $user->isMonitor();

        // -------------------------------------------------------------
        // 1. Alertas de CNH e Cursos de Condutores (RN-05)
        // -------------------------------------------------------------
        if ($isAdminOrAtendente || $isMotorista) {
            $motoristasQuery = Motorista::where('status', 'ATIVO')
                ->where(function ($q) use ($hoje) {
                    $q->whereDate('validade_cnh', '<=', $hoje->copy()->addDays(60))
                      ->orWhereDate('validade_curso_transporte_escolar', '<=', $hoje->copy()->addDays(60))
                      ->orWhereNull('validade_curso_transporte_escolar');
                });

            // Se for motorista, restringe APENAS ao próprio registro
            if ($isMotorista) {
                $motoristaModel = $user->resolveMotorista();
                if ($motoristaModel) {
                    $motoristasQuery->where('id', $motoristaModel->id);
                } else {
                    $motoristasQuery->whereRaw('1 = 0');
                }
            }

            $motoristas = $motoristasQuery->get();

            foreach ($motoristas as $m) {
                $valCnh = $m->validade_cnh ? Carbon::parse($m->validade_cnh) : null;
                $diasCnh = $valCnh ? (int) $hoje->diffInDays($valCnh, false) : 0;
                $linkMotorista = $isMotorista ? route('planejamento-escalas.index') : route('motoristas.index');

                if ($diasCnh < 0) {
                    $notifications[] = [
                        'id' => "cnh-vencida-{$m->id}",
                        'tipo' => 'cnh',
                        'severidade' => 'critico',
                        'prioridade' => 100,
                        'titulo' => $isMotorista ? "Sua CNH está vencida!" : "CNH Vencida: {$m->nome}",
                        'descricao' => "CNH vencida há " . abs($diasCnh) . " dias. Condutor bloqueado para escalas.",
                        'link' => $linkMotorista,
                        'tempo' => 'Imediato',
                    ];
                } elseif ($diasCnh <= 30) {
                    $notifications[] = [
                        'id' => "cnh-critica-{$m->id}",
                        'tipo' => 'cnh',
                        'severidade' => 'critico',
                        'prioridade' => 85,
                        'titulo' => $isMotorista ? "Sua CNH expira em breve" : "CNH a Vencer (30d): {$m->nome}",
                        'descricao' => "CNH expira em {$diasCnh} dias ({$valCnh?->format('d/m/Y')}). Providenciar renovação DETRAN.",
                        'link' => $linkMotorista,
                        'tempo' => "{$diasCnh} dias",
                    ];
                } elseif ($diasCnh <= 60) {
                    $notifications[] = [
                        'id' => "cnh-alerta-{$m->id}",
                        'tipo' => 'cnh',
                        'severidade' => 'alerta',
                        'prioridade' => 60,
                        'titulo' => $isMotorista ? "Aviso: Sua CNH vence em 60 dias" : "Aviso de CNH (60d): {$m->nome}",
                        'descricao' => "Validade expira em {$diasCnh} dias ({$valCnh?->format('d/m/Y')}).",
                        'link' => $linkMotorista,
                        'tempo' => "{$diasCnh} dias",
                    ];
                }

                // Curso DETRAN de transporte escolar
                if ($m->validade_curso_transporte_escolar) {
                    $valCurso = Carbon::parse($m->validade_curso_transporte_escolar);
                    $diasCurso = (int) $hoje->diffInDays($valCurso, false);
                    if ($diasCurso < 0) {
                        $notifications[] = [
                            'id' => "curso-vencido-{$m->id}",
                            'tipo' => 'curso',
                            'severidade' => 'critico',
                            'prioridade' => 95,
                            'titulo' => $isMotorista ? "Seu Curso DETRAN está Vencido" : "Curso DETRAN Vencido: {$m->nome}",
                            'descricao' => "Curso de Transporte Escolar vencido em " . $valCurso->format('d/m/Y') . ".",
                            'link' => $linkMotorista,
                            'tempo' => 'Imediato',
                        ];
                    } elseif ($diasCurso <= 30) {
                        $notifications[] = [
                            'id' => "curso-critico-{$m->id}",
                            'tipo' => 'curso',
                            'severidade' => 'alerta',
                            'prioridade' => 70,
                            'titulo' => $isMotorista ? "Seu Curso DETRAN a Vencer" : "Curso DETRAN a Vencer: {$m->nome}",
                            'descricao' => "Curso de Transporte Escolar expira em {$diasCurso} dias.",
                            'link' => $linkMotorista,
                            'tempo' => "{$diasCurso} dias",
                        ];
                    }
                } else {
                    $notifications[] = [
                        'id' => "curso-pendente-{$m->id}",
                        'tipo' => 'curso',
                        'severidade' => 'alerta',
                        'prioridade' => 45,
                        'titulo' => $isMotorista ? "Curso DETRAN Pendente" : "Curso DETRAN Pendente: {$m->nome}",
                        'descricao' => "Cadastro sem data de curso de transporte escolar informada.",
                        'link' => $linkMotorista,
                        'tempo' => 'Pendente',
                    ];
                }
            }
        }

        // -------------------------------------------------------------
        // 2. Alertas de Manutenção Preventiva de Óleo da Frota (RN-04)
        // -------------------------------------------------------------
        if ($isAdminOrAtendente || $isGestorFrota || $isMotorista) {
            $veiculosQuery = Veiculo::with('controleOleo')->whereHas('controleOleo');

            if ($isMotorista) {
                $veiculosVinculados = $user->getLinkedVeiculoIds() ?? [];
                $veiculosQuery->whereIn('id', $veiculosVinculados);
            }

            $veiculos = $veiculosQuery->get();

            foreach ($veiculos as $v) {
                $saldoKm = $v->controleOleo->km_proxima_troca - $v->km_atual;
                if ($saldoKm < 0) {
                    $notifications[] = [
                        'id' => "oleo-vencido-{$v->id}",
                        'tipo' => 'oleo',
                        'severidade' => 'critico',
                        'prioridade' => 90,
                        'titulo' => "Troca de Óleo Vencida: {$v->placa}",
                        'descricao' => "Ultrapassou em " . abs($saldoKm) . " KM o limite preventiva! Risco mecânico.",
                        'link' => route('manutencoes.index'),
                        'tempo' => abs($saldoKm) . ' KM atrasado',
                    ];
                } elseif ($saldoKm <= 500) {
                    $notifications[] = [
                        'id' => "oleo-atencao-{$v->id}",
                        'tipo' => 'oleo',
                        'severidade' => 'alerta',
                        'prioridade' => 65,
                        'titulo' => "Revisão Preventiva Próxima: {$v->placa}",
                        'descricao' => "Faltam apenas {$saldoKm} KM para a próxima troca de óleo e filtros.",
                        'link' => route('manutencoes.index'),
                        'tempo' => "{$saldoKm} KM restantes",
                    ];
                }
            }
        }

        // -------------------------------------------------------------
        // 2b. Ordens de Manutenção Pendentes / Veículos em Oficina
        // -------------------------------------------------------------
        if ($isAdminOrAtendente || $isGestorFrota || $isMotorista) {
            $osQuery = OrdemManutencao::with('veiculo')
                ->whereIn('fase', ['PENDENTE', 'EM_ANDAMENTO']);

            if ($isMotorista) {
                $veiculosVinculados = $user->getLinkedVeiculoIds() ?? [];
                $osQuery->whereIn('veiculo_id', $veiculosVinculados);
            }

            $ordensPendentes = $osQuery->orderBy('data_servico', 'asc')->get();

            foreach ($ordensPendentes as $os) {
                $placa = $os->veiculo?->placa ?? 'Veículo';
                $notifications[] = [
                    'id' => "os-pendente-{$os->id}",
                    'tipo' => 'manutencao',
                    'severidade' => 'alerta',
                    'prioridade' => 80,
                    'titulo' => $isMotorista ? "Manutenção do Seu Veículo: {$placa}" : "O.S. em Aberto: {$placa}",
                    'descricao' => "Serviço: {$os->servico_executado}" . ($os->oficina_fornecedor ? " ({$os->oficina_fornecedor})" : ""),
                    'link' => route('manutencoes.index'),
                    'tempo' => $os->fase === 'EM_ANDAMENTO' ? 'Na oficina' : 'Aguardando',
                ];
            }
        }

        // -------------------------------------------------------------
        // 3. Rematrículas Familiares Online Pendentes de Homologação (RF-07)
        // -------------------------------------------------------------
        if ($isAdminOrAtendente) {
            $rematriculasPendentes = SolicitacaoRematricula::where('status', 'PENDENTE')->count();
            if ($rematriculasPendentes > 0) {
                $notifications[] = [
                    'id' => 'rematriculas-pendentes',
                    'tipo' => 'rematricula',
                    'severidade' => 'info',
                    'prioridade' => 50,
                    'titulo' => 'Rematrículas Familiares Pendentes',
                    'descricao' => "Há {$rematriculasPendentes} solicitações online aguardando deferimento na SEMED.",
                    'link' => route('admin.rematriculas.index'),
                    'tempo' => 'Aguardando',
                ];
            }
        }

        // -------------------------------------------------------------
        // 4. Alerta de Frequência / Evasão para Monitores e Condutores
        // -------------------------------------------------------------
        if ($isMonitor || $isMotorista) {
            $linhasEscopo = $user->getLinkedLinhaIds() ?? [];
            if (!empty($linhasEscopo)) {
                $matriculasCriticas = MatriculaTransporte::whereIn('linha_id', $linhasEscopo)
                    ->where('status_vaga', 'ATIVA')
                    ->whereHas('registrosFrequencia', fn ($rq) => $rq->where('presente', false))
                    ->with(['aluno', 'linha'])
                    ->get()
                    ->filter(fn ($mat) => $mat->faltas_consecutivas >= 10)
                    ->take(5);

                foreach ($matriculasCriticas as $mat) {
                    $notifications[] = [
                        'id' => "evasao-{$mat->id}",
                        'tipo' => 'frequencia',
                        'severidade' => 'alerta',
                        'prioridade' => 75,
                        'titulo' => "Risco de Evasão: {$mat->aluno->nome}",
                        'descricao' => "{$mat->faltas_consecutivas} faltas consecutivas na Linha {$mat->linha->nome}.",
                        'link' => route('frequencia.index', ['linha_id' => $mat->linha_id]),
                        'tempo' => "{$mat->faltas_consecutivas} faltas",
                    ];
                }
            }
        }

        // -------------------------------------------------------------
        // 2b. Ordens de Manutenção Pendentes / Veículos em Oficina
        // -------------------------------------------------------------
        if ($isAdminOrAtendente || $isGestorFrota || $isMotorista) {
            $osQuery = OrdemManutencao::with('veiculo')
                ->whereIn('fase', ['PENDENTE', 'EM_ANDAMENTO']);

            if ($isMotorista) {
                $veiculosVinculados = $user->getLinkedVeiculoIds() ?? [];
                $osQuery->whereIn('veiculo_id', $veiculosVinculados);
            }

            $ordensPendentes = $osQuery->orderBy('data_servico', 'asc')->get();

            foreach ($ordensPendentes as $os) {
                $placa = $os->veiculo?->placa ?? 'Veículo';
                $notifications[] = [
                    'id' => "os-pendente-{$os->id}",
                    'tipo' => 'manutencao',
                    'severidade' => 'alerta',
                    'prioridade' => 80,
                    'titulo' => $isMotorista ? "Manutenção do Seu Veículo: {$placa}" : "O.S. em Aberto: {$placa}",
                    'descricao' => "Serviço: {$os->servico_executado}" . ($os->oficina_fornecedor ? " ({$os->oficina_fornecedor})" : ""),
                    'link' => route('manutencoes.index'),
                    'tempo' => $os->fase === 'EM_ANDAMENTO' ? 'Na oficina' : 'Aguardando',
                ];
            }
        }

        // Ordenar por prioridade decrescente
        usort($notifications, fn ($a, $b) => $b['prioridade'] <=> $a['prioridade']);

        return [
            'unread_count' => count($notifications),
            'items' => array_slice($notifications, 0, 10),
        ];
    }
}
