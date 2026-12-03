<?php

namespace App\Actions\Bairro;

use App\Models\BairroComunidade;
use App\Services\AuditService;

class UpdateBairroAction
{
    public function execute(BairroComunidade $bairro, array $data): BairroComunidade
    {
        $snapshotBefore = $bairro->toArray();

        $bairro->update([
            'nome' => trim($data['nome']),
            'zona' => strtoupper($data['zona']),
        ]);

        $bairro->refresh();

        AuditService::log(
            'zoneamento',
            'atualizar',
            $bairro->id,
            "Comunidade/Bairro '{$bairro->nome}' atualizado.",
            $snapshotBefore,
            $bairro->toArray()
        );

        return $bairro;
    }
}
