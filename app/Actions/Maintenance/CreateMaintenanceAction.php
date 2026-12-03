<?php

namespace App\Actions\Maintenance;

use App\Models\OrdemManutencao;
use App\Models\Veiculo;
use Illuminate\Support\Facades\DB;

class CreateMaintenanceAction
{
    public function execute(array $data): OrdemManutencao
    {
        return DB::transaction(function () use ($data) {
            $data['servico_executado'] = mb_strtoupper(trim($data['servico_executado']), 'UTF-8');
            $data['oficina_fornecedor'] = mb_strtoupper(trim($data['oficina_fornecedor']), 'UTF-8');

            $ordem = OrdemManutencao::create($data);

            // Atualiza KM do veículo se informado e maior que o atual
            if (!empty($data['km_momento'])) {
                $veiculo = Veiculo::find($data['veiculo_id']);
                if ($veiculo && $data['km_momento'] > $veiculo->km_atual) {
                    $veiculo->update(['km_atual' => $data['km_momento']]);
                }
            }

            return $ordem;
        });
    }
}
