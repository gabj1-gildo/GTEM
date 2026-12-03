<?php

namespace App\Actions\Vehicle;

use App\Models\ControleOleo;
use App\Models\Veiculo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class ListVehiclesAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $tipo = $request->input('tipo');
        $status = $request->input('status');
        $frota = $request->input('frota');
        $user = $request->user();
        $linkedVeiculoIds = $user?->getLinkedVeiculoIds();

        $query = Veiculo::with(['controleOleo', 'linhas'])
            ->withCount('ordensManutencao');

        if ($linkedVeiculoIds !== null) {
            $query->whereIn('id', $linkedVeiculoIds);
        }

        if (!empty($search)) {
            $cleanedPlate = str_replace('-', '', $search);
            $query->where(function ($q) use ($search, $cleanedPlate) {
                $q->where('placa', 'ilike', "%{$search}%")
                  ->orWhere('placa', 'ilike', "%{$cleanedPlate}%")
                  ->orWhere('modelo', 'ilike', "%{$search}%")
                  ->orWhere('marca', 'ilike', "%{$search}%")
                  ->orWhere('e_contas', 'ilike', "%{$search}%");
            });
        }

        if (!empty($tipo)) {
            $query->where('tipo', $tipo);
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        if (!empty($frota)) {
            $query->where('frota', $frota);
        }

        $vehicles = $query->orderBy('placa', 'asc')->paginate(12)->withQueryString();

        // Stats summary for the top badges (com escopo operacional)
        $veiculoStatsQuery = Veiculo::query();
        $oleoQuery = ControleOleo::whereHas('veiculo', function ($q) {
            $q->whereColumn('veiculos.km_atual', '>=', 'controles_oleo.km_proxima_troca');
        });

        if ($linkedVeiculoIds !== null) {
            $veiculoStatsQuery->whereIn('id', $linkedVeiculoIds);
            $oleoQuery->whereIn('veiculo_id', $linkedVeiculoIds);
        }

        $total = (clone $veiculoStatsQuery)->count();
        $operacionais = (clone $veiculoStatsQuery)->where('status', 'OPERACIONAL')->count();
        $manutencao = (clone $veiculoStatsQuery)->where('status', 'MANUTENCAO')->count();
        $inativos = (clone $veiculoStatsQuery)->where('status', 'INATIVO')->count();
        $alertaOleo = $oleoQuery->count();

        return [
            'vehicles' => $vehicles,
            'filters' => [
                'search' => $search,
                'tipo' => $tipo,
                'status' => $status,
                'frota' => $frota,
            ],
            'stats' => [
                'total' => $total,
                'operacionais' => $operacionais,
                'manutencao' => $manutencao,
                'inativos' => $inativos,
                'alerta_oleo' => $alertaOleo,
            ],
        ];
    }
}
