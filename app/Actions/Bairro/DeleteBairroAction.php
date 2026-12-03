<?php

namespace App\Actions\Bairro;

use App\Models\BairroComunidade;
use App\Services\AuditService;

class DeleteBairroAction
{
    public function execute(BairroComunidade $bairro): void
    {
        $totalLinhas = $bairro->linhas()->count();
        if ($totalLinhas > 0) {
            throw new \DomainException("A comunidade/bairro '{$bairro->nome}' está vinculada a {$totalLinhas} rota(s) de transporte. Remova o vínculo das rotas antes de excluir.");
        }

        $snapshotBefore = $bairro->toArray();
        $nome = $bairro->nome;
        $id = $bairro->id;

        $bairro->delete();

        AuditService::log(
            'zoneamento',
            'excluir',
            $id,
            "Comunidade/Bairro '{$nome}' excluído do zoneamento municipal.",
            $snapshotBefore,
            null
        );
    }
}
