<?php

namespace App\Actions\Abastecimento;

use App\Models\Abastecimento;
use App\Services\AuditService;

class DeleteAbastecimentoAction
{
    public function execute(Abastecimento $abastecimento): void
    {
        $snapshot = $abastecimento->toArray();
        $veiculoPlaca = $abastecimento->veiculo?->placa ?? 'N/A';
        $id = $abastecimento->id;

        $abastecimento->delete();

        AuditService::log(
            'abastecimentos',
            'excluir',
            $id,
            "Abastecimento #{$id} do veículo {$veiculoPlaca} removido (soft delete).",
            $snapshot,
            null
        );
    }
}
