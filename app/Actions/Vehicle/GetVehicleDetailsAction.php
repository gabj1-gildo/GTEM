<?php

namespace App\Actions\Vehicle;

use App\Models\Veiculo;

class GetVehicleDetailsAction
{
    public function execute(Veiculo $veiculo): array
    {
        $veiculo->load([
            'controleOleo',
            'linhas.motoristaTitular',
            'ordensManutencao' => function ($q) {
                $q->orderBy('data_ordem', 'desc')->take(20);
            },
        ]);

        $trocaPendente = false;
        $kmRestanteOleo = null;
        if ($veiculo->controleOleo) {
            $kmRestanteOleo = $veiculo->controleOleo->km_proxima_troca - $veiculo->km_atual;
            $trocaPendente = $kmRestanteOleo <= 0;
        }

        $totalGastoManutencoes = $veiculo->ordensManutencao()->sum('valor_total');

        return [
            'veiculo' => $veiculo,
            'troca_pendente' => $trocaPendente,
            'km_restante_oleo' => $kmRestanteOleo,
            'total_gasto_manutencoes' => (float) $totalGastoManutencoes,
        ];
    }
}
