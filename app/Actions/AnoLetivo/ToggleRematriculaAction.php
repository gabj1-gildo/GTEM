<?php

namespace App\Actions\AnoLetivo;

use App\Models\AnoLetivo;

class ToggleRematriculaAction
{
    public function execute(AnoLetivo $anoLetivo): AnoLetivo
    {
        $anoLetivo->update([
            'permite_rematricula' => !$anoLetivo->permite_rematricula,
        ]);

        return $anoLetivo->fresh();
    }
}
