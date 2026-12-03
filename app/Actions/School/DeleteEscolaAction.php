<?php

namespace App\Actions\School;

use App\Models\Escola;
use Exception;

class DeleteEscolaAction
{
    public function execute(Escola $escola): void
    {
        if ($escola->alunos()->count() > 0) {
            throw new Exception("Não é possível excluir a escola pois existem {$escola->alunos()->count()} alunos vinculados.");
        }

        $escola->delete();
    }
}
