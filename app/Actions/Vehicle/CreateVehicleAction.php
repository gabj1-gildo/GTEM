<?php

namespace App\Actions\Vehicle;

use App\Models\ControleOleo;
use App\Models\Veiculo;
use Illuminate\Support\Facades\DB;

class CreateVehicleAction
{
    public function execute(array $data): Veiculo
    {
        return DB::transaction(function () use ($data) {
            $data['placa'] = strtoupper(trim($data['placa']));
            $data['marca'] = mb_strtoupper(trim($data['marca']), 'UTF-8');
            $data['modelo'] = mb_strtoupper(trim($data['modelo']), 'UTF-8');

            if (!isset($data['km_atual']) && isset($data['km_inicial'])) {
                $data['km_atual'] = $data['km_inicial'];
            }
            $data['intervalo_km_troca_oleo'] = (int) ($data['intervalo_km_troca_oleo'] ?? 10000);
            $data['intervalo_meses_troca_oleo'] = (int) ($data['intervalo_meses_troca_oleo'] ?? 6);

            $veiculo = Veiculo::create($data);

            // Cria automaticamente controle de óleo com os intervalos personalizados
            ControleOleo::create([
                'veiculo_id' => $veiculo->id,
                'data_ultima_troca' => now()->toDateString(),
                'km_ultima_troca' => $veiculo->km_atual,
                'km_proxima_troca' => $veiculo->km_atual + $veiculo->intervalo_km_troca_oleo,
            ]);

            \App\Services\AuditService::log(
                'Veículos',
                'CRIOU',
                $veiculo->id,
                "Cadastrou o veículo {$veiculo->placa} ({$veiculo->modelo}) com {$veiculo->km_inicial} km iniciais.",
                null,
                $veiculo->toArray()
            );

            return $veiculo;
        });
    }
}
