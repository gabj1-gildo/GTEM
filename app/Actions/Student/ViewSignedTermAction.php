<?php

namespace App\Actions\Student;

use App\Models\Aluno;
use App\Models\MatriculaTransporte;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ViewSignedTermAction
{
    public function execute(Aluno $aluno, ?int $matriculaId = null): StreamedResponse
    {
        if (auth()->user()?->isOperadorRota()) {
            abort(403, 'Acesso restrito: operadores de rota não possuem permissão para visualizar termos assinados.');
        }

        $matricula = $matriculaId
            ? MatriculaTransporte::where('aluno_id', $aluno->id)->find($matriculaId)
            : ($aluno->matriculaAtiva ?? $aluno->matriculasTransporte()->whereNotNull('termo_assinado_path')->first());

        if (!$matricula || !$matricula->termo_assinado_path || !Storage::disk('public')->exists($matricula->termo_assinado_path)) {
            abort(404, 'O arquivo do termo assinado não foi encontrado no armazenamento.');
        }

        return Storage::disk('public')->response($matricula->termo_assinado_path);
    }
}

