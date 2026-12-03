<?php

namespace App\Actions\Report;

use App\Models\OrdemManutencao;
use App\Models\Veiculo;
use Illuminate\Http\Request;

class GenerateTceMaintenanceReportAction
{
    public function execute(Request $request): array
    {
        $dataInicio = $request->input('data_inicio');
        $dataFim = $request->input('data_fim');
        $veiculoId = $request->input('veiculo_id');

        $query = OrdemManutencao::with('veiculo');

        if (!empty($dataInicio)) {
            $query->where('data_servico', '>=', $dataInicio);
        }

        if (!empty($dataFim)) {
            $query->where('data_servico', '<=', $dataFim);
        }

        if (!empty($veiculoId)) {
            $query->where('veiculo_id', $veiculoId);
        }

        $ordens = $query->orderBy('data_servico', 'desc')->get();

        // Totais Gerais
        $totalGeral = (float) $ordens->sum('valor_total');
        $totalPecas = (float) $ordens->sum('valor_pecas');
        $totalServicos = (float) $ordens->sum('valor_servicos');
        $totalOrdens = $ordens->count();
        $totalPreventivas = $ordens->where('tipo_manutencao', 'PREVENTIVA')->count();
        $totalCorretivas = $ordens->where('tipo_manutencao', 'CORRETIVA')->count();

        // Agrupamento por Veículo / Patrimônio Municipal E-Contas
        $despesasPorVeiculo = $ordens->groupBy('veiculo_id')->map(function ($items, $vId) {
            $veiculo = $items->first()->veiculo;
            return [
                'veiculo_id' => $vId,
                'placa' => $veiculo->placa ?? 'N/D',
                'modelo' => $veiculo->modelo ?? 'N/D',
                'e_contas' => $veiculo->e_contas ?? 'S/N',
                'ano' => $veiculo->ano_fabricacao ?? 'N/D',
                'total_ordens' => $items->count(),
                'total_preventivas' => $items->where('tipo_manutencao', 'PREVENTIVA')->count(),
                'total_corretivas' => $items->where('tipo_manutencao', 'CORRETIVA')->count(),
                'valor_pecas' => (float) $items->sum('valor_pecas'),
                'valor_servicos' => (float) $items->sum('valor_servicos'),
                'valor_total' => (float) $items->sum('valor_total'),
            ];
        })->sortByDesc('valor_total')->values();

        $veiculosOptions = Veiculo::orderBy('placa')->get(['id', 'placa', 'modelo', 'e_contas']);

        return [
            'filters' => [
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim,
                'veiculo_id' => $veiculoId,
            ],
            'kpis' => [
                'total_investido' => $totalGeral,
                'total_pecas' => $totalPecas,
                'total_servicos' => $totalServicos,
                'total_ordens' => $totalOrdens,
                'total_preventivas' => $totalPreventivas,
                'total_corretivas' => $totalCorretivas,
            ],
            'por_veiculo' => $despesasPorVeiculo,
            'ordens_recentes' => $ordens->take(50)->map(function ($o) {
                return [
                    'id' => $o->id,
                    'numero_ordem' => $o->numero_ordem ?? 'OS-'.$o->id,
                    'data_servico' => $o->data_servico?->format('Y-m-d'),
                    'placa' => $o->veiculo->placa ?? '—',
                    'fornecedor' => $o->oficina_fornecedor,
                    'servico' => $o->servico_executado,
                    'tipo' => $o->tipo_manutencao,
                    'valor_total' => (float) $o->valor_total,
                ];
            }),
            'veiculos' => $veiculosOptions,
        ];
    }
}
