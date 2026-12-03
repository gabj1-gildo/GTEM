<?php

namespace App\Actions\Bairro;

use App\Models\BairroComunidade;
use App\Services\AuditService;

class CreateBairroAction
{
    public function execute(array $data): BairroComunidade
    {
        $bairro = BairroComunidade::create([
            'nome' => trim($data['nome']),
            'zona' => strtoupper($data['zona']),
        ]);

        AuditService::log(
            'zoneamento',
            'criar',
            $bairro->id,
            "Comunidade/Bairro '{$bairro->nome}' ({$bairro->zona}) cadastrado no zoneamento municipal.",
            null,
            $bairro->toArray()
        );

        return $bairro;
    }
}
