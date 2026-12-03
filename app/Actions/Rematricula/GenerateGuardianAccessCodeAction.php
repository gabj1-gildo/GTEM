<?php

namespace App\Actions\Rematricula;

use App\Models\Responsavel;

class GenerateGuardianAccessCodeAction
{
    /**
     * Gera o Código Familiar padronizado GTEM-0000 (estritamente 4 dígitos numéricos).
     */
    public function execute(): string
    {
        $nextNum = ((int) Responsavel::max('id')) + 1;

        do {
            $code = sprintf('GTEM-%04d', $nextNum);
            $nextNum++;
        } while (Responsavel::where('codigo_acesso', $code)->exists());

        return $code;
    }
}
