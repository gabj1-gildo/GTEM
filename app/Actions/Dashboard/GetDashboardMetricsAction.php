<?php

namespace App\Actions\Dashboard;

use App\Models\Abastecimento;
use App\Models\Aluno;
use App\Models\AnoLetivo;
use App\Models\ControleOleo;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\Motorista;
use App\Models\OrdemManutencao;
use App\Models\User;
use App\Models\Veiculo;
use Carbon\Carbon;

class GetDashboardMetricsAction
{
    public function execute(?User $user = null): array
    {
        $user = $user ?? auth()->user();
        $anoLetivo = (int) (session('ano_letivo_selecionado') ?: (AnoLetivo::getAtivo()->ano ?? 2026));
        $cacheKey = "dashboard_metrics_" . ($user?->id ?? 'guest') . "_{$anoLetivo}";

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 30, function () use ($user, $anoLetivo) {
            return $this->computeMetrics($user, $anoLetivo);
        });
    }

    private function computeMetrics(?User $user, int $anoLetivo): array
    {
        $hoje = Carbon::today();

        $isAdminOrAtendente = !$user || $user->isAdmin() || $user->isAtendente();
        $isGestorFrota = $user && $user->isGestorFrota();
        $isMotorista = $user && $user->isMotorista();
        $isMonitor = $user && $user->isMonitor();

        $linkedLinhaIds = $user?->getLinkedLinhaIds();
        $linkedVeiculoIds = $user?->getLinkedVeiculoIds();

        // 1. Totais Globais ou com Escopo
        $alunosQuery = MatriculaTransporte::where('ano_letivo', $anoLetivo)
            ->where('status_vaga', 'ATIVA');
        if ($linkedLinhaIds !== null) {
            $alunosQuery->whereIn('linha_id', $linkedLinhaIds);
        }
        $totalAlunos = (clone $alunosQuery)->distinct('aluno_id')->count('aluno_id');

        $veiculosQuery = Veiculo::query();
        if ($linkedVeiculoIds !== null) {
            $veiculosQuery->whereIn('id', $linkedVeiculoIds);
        }
        $veiculoStats = (clone $veiculosQuery)->selectRaw("
            COUNT(*) as total,
            COUNT(CASE WHEN status = 'OPERACIONAL' THEN 1 END) as operacionais,
            COUNT(CASE WHEN status = 'MANUTENCAO' THEN 1 END) as manutencao
        ")->first();
        $totalVeiculos = (int) ($veiculoStats->total ?? 0);
        $veiculosOperacionais = (int) ($veiculoStats->operacionais ?? 0);
        $veiculosManutencao = (int) ($veiculoStats->manutencao ?? 0);

        $linhasQuery = Linha::query();
        if ($linkedLinhaIds !== null) {
            $linhasQuery->whereIn('id', $linkedLinhaIds);
        }
        $totalLinhas = (clone $linhasQuery)->count();

        $manutencaoQuery = OrdemManutencao::query();
        if ($linkedVeiculoIds !== null) {
            $manutencaoQuery->whereIn('veiculo_id', $linkedVeiculoIds);
        }
        $totalGastoManutencao = (clone $manutencaoQuery)->sum('valor_total');

        // Total de Abastecimentos no Mês (especialmente para Gestor e Motorista)
        $totalAbastecimentosMes = (float) Abastecimento::whereYear('data_abastecimento', $hoje->year)
            ->whereMonth('data_abastecimento', $hoje->month)
            ->when($linkedVeiculoIds !== null, fn ($q) => $q->whereIn('veiculo_id', $linkedVeiculoIds))
            ->sum('valor_total');

        // 2. Alertas de Óleo por KM
        $veiculosAlertaOleoQuery = Veiculo::with('controleOleo')
            ->whereHas('controleOleo');
        if ($linkedVeiculoIds !== null) {
            $veiculosAlertaOleoQuery->whereIn('id', $linkedVeiculoIds);
        }
        $veiculosAlertaOleo = $veiculosAlertaOleoQuery->get()
            ->filter(fn ($v) => in_array($v->status_oleo, ['ATENCAO', 'VENCIDO']))
            ->values();

        // 3. Alertas de CNH a vencer (apenas para Admin, Atendente ou o próprio Motorista)
        $motoristasAlertaCnh = collect();
        if ($isAdminOrAtendente || $isMotorista) {
            $cnhQuery = Motorista::where('status', 'ATIVO');
            if ($isMotorista) {
                $motoristaModel = $user->resolveMotorista();
                if ($motoristaModel) {
                    $cnhQuery->where('id', $motoristaModel->id);
                } else {
                    $cnhQuery->whereRaw('1 = 0');
                }
            }
            $motoristasAlertaCnh = $cnhQuery->get()
                ->filter(fn ($m) => in_array($m->status_cnh, ['ALERTA', 'CRITICO', 'VENCIDA']))
                ->values();
        }

        // 4. Ocupação e Capacidade das Linhas no Ano Letivo Selecionado
        $linhasOcupacaoQuery = Linha::with(['veiculo', 'motoristaTitular'])
            ->withCount(['matriculasTransporte as total_alunos' => fn ($q) => $q->where('status_vaga', 'ATIVA')->where('ano_letivo', $anoLetivo)]);
        if ($linkedLinhaIds !== null) {
            $linhasOcupacaoQuery->whereIn('id', $linkedLinhaIds);
        }
        $linhasOcupacao = $linhasOcupacaoQuery->get()
            ->map(function ($linha) {
                $capacidade = $linha->veiculo ? $linha->veiculo->capacidade_passageiros : 30;
                $percentual = $capacidade > 0 ? round(($linha->total_alunos / $capacidade) * 100) : 0;

                return [
                    'id' => $linha->id,
                    'nome' => $linha->nome,
                    'tipo' => $linha->tipo_itinerario,
                    'veiculo_placa' => $linha->veiculo?->placa ?? 'N/D',
                    'veiculo_modelo' => $linha->veiculo?->modelo ?? 'Ônibus Escolar',
                    'motorista' => $linha->motoristaTitular?->nome ?? 'A Definir',
                    'capacidade' => $capacidade,
                    'alunos_matriculados' => $linha->total_alunos,
                    'vagas_restantes' => max(0, $capacidade - $linha->total_alunos),
                    'percentual_ocupacao' => min(100, $percentual),
                ];
            });

        // 5. Últimas Ordens de Manutenção
        $ultimasManutencoesQuery = OrdemManutencao::with('veiculo')
            ->orderBy('data_servico', 'desc')
            ->limit(5);
        if ($linkedVeiculoIds !== null) {
            $ultimasManutencoesQuery->whereIn('veiculo_id', $linkedVeiculoIds);
        }
        $ultimasManutencoes = $ultimasManutencoesQuery->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'placa' => $m->veiculo?->placa ?? 'DIVERSOS',
                'servico' => $m->servico_executado,
                'oficina' => $m->oficina_fornecedor,
                'data' => $m->data_servico->format('d/m/Y'),
                'valor_total' => $m->valor_total,
                'tipo' => $m->tipo_manutencao,
            ]);

        // 6. Alertas Formatados para o Radar Preventivo
        $alertasRadar = [];

        if (!$isMonitor) {
            foreach ($veiculosAlertaOleo as $v) {
                $saldoKm = $v->controleOleo->km_proxima_troca - $v->km_atual;
                $alertasRadar[] = [
                    'tipo' => 'OLEO',
                    'nivel' => $saldoKm < 0 ? 'CRITICO' : 'ATENCAO',
                    'titulo' => "Revisão Preventiva / Troca de Óleo: {$v->placa}",
                    'subtitulo' => $saldoKm < 0
                        ? "Ultrapassou em " . abs($saldoKm) . " KM o limite de troca!"
                        : "Faltam apenas {$saldoKm} KM para a próxima troca de óleo.",
                    'entidade_id' => $v->id,
                ];
            }
        }

        if ($isAdminOrAtendente || $isMotorista) {
            foreach ($motoristasAlertaCnh as $m) {
                $dias = $hoje->diffInDays($m->validade_cnh, false);
                $alertasRadar[] = [
                    'tipo' => 'CNH',
                    'nivel' => $dias < 0 ? 'CRITICO' : ($dias <= 30 ? 'ALTO' : 'MEDIO'),
                    'titulo' => $isMotorista ? "Validade da Sua CNH" : "Validade da CNH: {$m->nome}",
                    'subtitulo' => $dias < 0
                        ? "CNH vencida há " . abs($dias) . " dias!"
                        : "Vence em {$dias} dias ({$m->validade_cnh->format('d/m/Y')}). Categoria: {$m->categoria_cnh}",
                    'entidade_id' => $m->id,
                ];
            }
        }

        return [
            'total_alunos' => $totalAlunos,
            'total_veiculos' => $totalVeiculos,
            'total_linhas' => $totalLinhas,
            'total_gasto_manutencao' => (float)$totalGastoManutencao,
            'veiculos_operacionais' => $veiculosOperacionais,
            'veiculos_manutencao' => $veiculosManutencao,
            'total_abastecimentos_mes' => (float)$totalAbastecimentosMes,
            'alerta_oleo_count' => $veiculosAlertaOleo->count(),
            'alerta_cnh_count' => $motoristasAlertaCnh->count(),
            'linhas_ocupacao' => $linhasOcupacao,
            'ultimas_manutencoes' => $ultimasManutencoes,
            'alertas_radar' => $alertasRadar,
        ];
    }
}
