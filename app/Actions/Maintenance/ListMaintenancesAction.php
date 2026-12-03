<?php

namespace App\Actions\Maintenance;

use App\Models\OrdemManutencao;
use App\Models\Veiculo;
use Illuminate\Http\Request;

class ListMaintenancesAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $veiculoId = $request->input('veiculo_id');
        $tipo = $request->input('tipo');
        $statusOleo = $request->input('status_oleo');
        $dataInicio = $request->input('data_inicio');
        $dataFim = $request->input('data_fim');
        $user = $request->user();
        $linkedVeiculoIds = $user?->getLinkedVeiculoIds();

        // Carrega todos os veículos do escopo com seu controle de óleo para classificação rápida (RN-04 / RN-05)
        $veiculosQuery = Veiculo::with('controleOleo')->orderBy('placa');
        if ($linkedVeiculoIds !== null) {
            $veiculosQuery->whereIn('id', $linkedVeiculoIds);
        }

        $todosVeiculos = $veiculosQuery->get();

        $vencidosIds = [];
        $atencaoIds = [];
        $regularIds = [];
        $veiculosAlertaOleo = [];
        $veiculosOptions = [];

        foreach ($todosVeiculos as $v) {
            $ctrl = $v->controleOleo;
            $kmAtual = (int) $v->km_atual;
            $kmProxima = $ctrl ? (int) $ctrl->km_proxima_troca : ($kmAtual + 10000);
            $saldoKm = $kmProxima - $kmAtual;

            if ($ctrl && $saldoKm <= 0) {
                $stOleo = 'VENCIDO';
                $vencidosIds[] = $v->id;
            } elseif ($ctrl && $saldoKm <= 500) {
                $stOleo = 'ATENCAO';
                $atencaoIds[] = $v->id;
            } else {
                $stOleo = 'REGULAR';
                $regularIds[] = $v->id;
            }

            $veiculoPayload = [
                'id' => $v->id,
                'placa' => $v->placa,
                'modelo' => $v->modelo,
                'km_atual' => $kmAtual,
                'km_proxima_troca' => $kmProxima,
                'km_ultima_troca' => $ctrl ? (int) $ctrl->km_ultima_troca : null,
                'data_ultima_troca' => $ctrl?->data_ultima_troca?->format('Y-m-d'),
                'saldo_km' => $saldoKm,
                'status_oleo' => $stOleo,
            ];

            $veiculosOptions[] = $veiculoPayload;

            if (in_array($stOleo, ['VENCIDO', 'ATENCAO'], true)) {
                $veiculosAlertaOleo[] = $veiculoPayload;
            }
        }

        // Ordena os veículos em alerta: primeiro os mais vencidos (menor saldo_km)
        usort($veiculosAlertaOleo, fn (array $a, array $b) => $a['saldo_km'] <=> $b['saldo_km']);

        $query = OrdemManutencao::with(['veiculo.controleOleo']);

        if ($linkedVeiculoIds !== null) {
            $query->whereIn('veiculo_id', $linkedVeiculoIds);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('numero_ordem', 'ilike', "%{$search}%")
                    ->orWhere('servico_executado', 'ilike', "%{$search}%")
                    ->orWhere('oficina_fornecedor', 'ilike', "%{$search}%")
                    ->orWhereHas('veiculo', function ($vq) use ($search) {
                        $vq->where('placa', 'ilike', "%{$search}%")
                            ->orWhere('modelo', 'ilike', "%{$search}%");
                    });
            });
        }

        if (!empty($veiculoId)) {
            $query->where('veiculo_id', $veiculoId);
        }

        if (!empty($tipo)) {
            $query->where('tipo_manutencao', $tipo);
        }

        if (!empty($statusOleo)) {
            $idsFiltroOleo = match ($statusOleo) {
                'VENCIDO' => $vencidosIds,
                'ATENCAO' => $atencaoIds,
                'ALERTA' => array_merge($vencidosIds, $atencaoIds),
                'REGULAR' => $regularIds,
                default => null,
            };

            if (is_array($idsFiltroOleo)) {
                $query->whereIn('veiculo_id', !empty($idsFiltroOleo) ? $idsFiltroOleo : [0]);
            }
        }

        if (!empty($dataInicio)) {
            $query->where('data_servico', '>=', $dataInicio);
        }

        if (!empty($dataFim)) {
            $query->where('data_servico', '<=', $dataFim);
        }

        $maintenances = $query->orderBy('data_servico', 'desc')->paginate(15)->withQueryString();

        // Enriquece cada ordem com o status de óleo atual do veículo para fácil visualização na tabela
        $veiculoMap = collect($veiculosOptions)->keyBy('id');
        $maintenances->getCollection()->transform(function (OrdemManutencao $order) use ($veiculoMap) {
            if ($order->veiculo && $veiculoMap->has($order->veiculo_id)) {
                $info = $veiculoMap->get($order->veiculo_id);
                $order->veiculo->setAttribute('status_oleo', $info['status_oleo']);
                $order->veiculo->setAttribute('saldo_km', $info['saldo_km']);
                $order->veiculo->setAttribute('km_atual', $info['km_atual']);
                $order->veiculo->setAttribute('km_proxima_troca', $info['km_proxima_troca']);
            }
            return $order;
        });

        // KPIs Globais (com escopo operacional)
        $ordemStatsQuery = OrdemManutencao::query();
        if ($linkedVeiculoIds !== null) {
            $ordemStatsQuery->whereIn('veiculo_id', $linkedVeiculoIds);
        }

        $totalInvestido = (clone $ordemStatsQuery)->sum('valor_total');
        $totalOrdens = (clone $ordemStatsQuery)->count();
        $totalPreventivas = (clone $ordemStatsQuery)->where('tipo_manutencao', 'PREVENTIVA')->count();
        $totalCorretivas = (clone $ordemStatsQuery)->where('tipo_manutencao', 'CORRETIVA')->count();

        return [
            'maintenances' => $maintenances,
            'filters' => [
                'search' => $search,
                'veiculo_id' => $veiculoId,
                'tipo' => $tipo,
                'status_oleo' => $statusOleo,
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim,
            ],
            'stats' => [
                'total_investido' => (float) $totalInvestido,
                'total_ordens' => $totalOrdens,
                'total_preventivas' => $totalPreventivas,
                'total_corretivas' => $totalCorretivas,
                'alertas_oleo' => count($vencidosIds) + count($atencaoIds),
                'oleo_vencidos' => count($vencidosIds),
                'oleo_atencao' => count($atencaoIds),
                'oleo_regular' => count($regularIds),
            ],
            'veiculos_alerta_oleo' => $veiculosAlertaOleo,
            'options' => [
                'veiculos' => $veiculosOptions,
            ],
        ];
    }
}
