<?php

namespace App\Actions\Rematricula;

use App\Models\Responsavel;

class ResetGuardianAccessCodeAction
{
    public function __construct(
        protected GenerateGuardianAccessCodeAction $generateAction
    ) {}

    public function execute(Responsavel $responsavel): Responsavel
    {
        $newCode = $this->generateAction->execute();

        $responsavel->update([
            'codigo_acesso' => $newCode,
            'tentativas_falhas' => 0,
            'bloqueado_ate' => null,
        ]);

        return $responsavel;
    }
}
