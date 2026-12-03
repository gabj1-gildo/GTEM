<?php

namespace App\Actions\Vehicle;

use App\Models\Veiculo;

class UpdateVehicleAction
{
    public function execute(Veiculo $veiculo, array $data): Veiculo
    {
        $before = $veiculo->toArray();

        $data['placa'] = strtoupper(trim($data['placa']));
        $data['marca'] = mb_strtoupper(trim($data['marca']), 'UTF-8');
        $data['modelo'] = mb_strtoupper(trim($data['modelo']), 'UTF-8');

        $veiculo->update($data);
        $after = $veiculo->fresh();

        \App\Services\AuditService::log(
            'Veículos',
            'ATUALIZOU',
            $veiculo->id,
            "Atualizou o cadastro do veículo {$veiculo->placa} ({$veiculo->modelo}).",
            $before,
            $after->toArray()
        );

        return $after;
    }
}
