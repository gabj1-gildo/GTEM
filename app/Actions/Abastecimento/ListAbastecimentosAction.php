<?php

namespace App\Actions\Abastecimento;

use App\Models\Abastecimento;
use App\Models\Motorista;
use App\Models\Veiculo;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ListAbastecimentosAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $veiculoId = $request->input('veiculo_id');
        $motoristaId = $request->input('motorista_id');
        $tipoCombustivel = $request->input('tipo_combustivel');
        $dataInicio = $request->input('data_inicio');
        $dataFim = $request->input('data_fim');
        $user = $request->user();
        $linkedVeiculoIds = $user?->getLinkedVeiculoIds();

        $query = Abastecimento::with(['veiculo:id,placa,modelo,marca,frota,capacidade_tanque', 'motorista:id,nome,categoria_cnh', 'user:id,name']);

        if ($linkedVeiculoIds !== null) {
            $query->whereIn('veiculo_id', $linkedVeiculoIds);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('posto_combustivel', 'ilike', "%{$search}%")
                  ->orWhere('numero_requisicao', 'ilike', "%{$search}%")
                  ->orWhere('cupom_fiscal', 'ilike', "%{$search}%")
                  ->orWhereHas('veiculo', function ($vq) use ($search) {
                      $vq->where('placa', 'ilike', "%{$search}%")
                         ->orWhere('modelo', 'ilike', "%{$search}%");
                  })
                  ->orWhereHas('motorista', function ($mq) use ($search) {
                      $mq->where('nome', 'ilike', "%{$search}%");
                  });
            });
        }

        if (!empty($veiculoId)) {
            $query->where('veiculo_id', $veiculoId);
        }

        if (!empty($motoristaId)) {
            $query->where('motorista_id', $motoristaId);
        }

        if (!empty($tipoCombustivel)) {
            $query->where('tipo_combustivel', $tipoCombustivel);
        }

        if (!empty($dataInicio)) {
            $query->whereDate('data_abastecimento', '>=', $dataInicio);
        }

        if (!empty($dataFim)) {
            $query->whereDate('data_abastecimento', '<=', $dataFim);
        }

        $abastecimentos = $query->orderBy('data_abastecimento', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Totalizadores globais do mês atual ou conforme filtro
        $mesAtual = Carbon::now()->month;
        $anoAtual = Carbon::now()->year;

        $baseStatsQuery = Abastecimento::query();
        if ($linkedVeiculoIds !== null) {
            $baseStatsQuery->whereIn('veiculo_id', $linkedVeiculoIds);
        }

        if (!empty($dataInicio) || !empty($dataFim)) {
            if (!empty($dataInicio)) $baseStatsQuery->whereDate('data_abastecimento', '>=', $dataInicio);
            if (!empty($dataFim)) $baseStatsQuery->whereDate('data_abastecimento', '<=', $dataFim);
        } else {
            // Padrão: mês corrente se sem filtro de data
            $baseStatsQuery->whereYear('data_abastecimento', $anoAtual)
                ->whereMonth('data_abastecimento', $mesAtual);
        }

        $totalGasto = (clone $baseStatsQuery)->sum('valor_total');
        $totalLitros = (clone $baseStatsQuery)->sum('quantidade_litros');
        $totalAbastecimentos = (clone $baseStatsQuery)->count();
        $mediaConsumo = (clone $baseStatsQuery)->whereNotNull('consumo_medio_kml')->where('consumo_medio_kml', '>', 0)->avg('consumo_medio_kml');

        // Veículo com maior consumo/gasto no período
        $veiculoMaisAbastecido = (clone $baseStatsQuery)
            ->select('veiculo_id')
            ->selectRaw('SUM(valor_total) as total_valor, COUNT(*) as qtd')
            ->groupBy('veiculo_id')
            ->orderByDesc('total_valor')
            ->with('veiculo:id,placa,modelo')
            ->first();

        $veiculosOptionsQuery = Veiculo::select('id', 'placa', 'modelo', 'tipo', 'capacidade_tanque')->orderBy('placa');
        if ($linkedVeiculoIds !== null) {
            $veiculosOptionsQuery->whereIn('id', $linkedVeiculoIds);
        }
        $veiculosOptions = $veiculosOptionsQuery->get();

        $motoristasOptions = Motorista::select('id', 'nome', 'categoria_cnh')
            ->where('status', 'ATIVO')
            ->orderBy('nome')
            ->get();

        return [
            'abastecimentos' => $abastecimentos,
            'filters' => [
                'search' => $search,
                'veiculo_id' => $veiculoId,
                'motorista_id' => $motoristaId,
                'tipo_combustivel' => $tipoCombustivel,
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim,
            ],
            'stats' => [
                'total_gasto' => (float) $totalGasto,
                'total_litros' => (float) $totalLitros,
                'total_abastecimentos' => $totalAbastecimentos,
                'media_consumo_kml' => $mediaConsumo ? round((float) $mediaConsumo, 2) : 0,
                'veiculo_destaque' => $veiculoMaisAbastecido ? [
                    'placa' => $veiculoMaisAbastecido->veiculo?->placa ?? 'N/A',
                    'modelo' => $veiculoMaisAbastecido->veiculo?->modelo ?? '',
                    'total_valor' => (float) $veiculoMaisAbastecido->total_valor,
                ] : null,
                'periodo_rotulo' => (!empty($dataInicio) || !empty($dataFim)) ? 'Período Filtrado' : 'Mês Atual',
            ],
            'options' => [
                'veiculos' => $veiculosOptions,
                'motoristas' => $motoristasOptions,
                'tipos_combustivel' => [
                    ['value' => 'DIESEL_S10', 'label' => 'Diesel S10'],
                    ['value' => 'DIESEL_S500', 'label' => 'Diesel S500'],
                    ['value' => 'GASOLINA_COMUM', 'label' => 'Gasolina Comum'],
                    ['value' => 'GASOLINA_ADITIVADA', 'label' => 'Gasolina Aditivada'],
                    ['value' => 'ETANOL', 'label' => 'Etanol'],
                    ['value' => 'ARLA_32', 'label' => 'Arla 32'],
                ],
            ],
        ];
    }
}
