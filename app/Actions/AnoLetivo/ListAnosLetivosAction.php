<?php

namespace App\Actions\AnoLetivo;

use App\Models\AnoLetivo;
use App\Models\MatriculaTransporte;

class ListAnosLetivosAction
{
    public function execute(): array
    {
        $anosLetivos = AnoLetivo::query()
            ->withCount([
                'matriculasTransporte as total_matriculas' => fn ($q) => $q->where('status_vaga', 'ATIVA'),
                'filasEspera as total_espera' => fn ($q) => $q->where('status', 'AGUARDANDO'),
            ])
            ->orderBy('ano', 'desc')
            ->get();

        $anoAtivo = $anosLetivos->firstWhere('ativo', true) ?? $anosLetivos->first();
        $totalAnos = $anosLetivos->count();
        $rematriculasAbertas = $anosLetivos->where('permite_rematricula', true)->count();
        $totalMatriculasAtivo = $anoAtivo ? $anoAtivo->total_matriculas : 0;

        return [
            'anosLetivos' => $anosLetivos,
            'stats' => [
                'ano_ativo' => $anoAtivo?->ano ?? 2026,
                'total_anos' => $totalAnos,
                'rematriculas_abertas' => $rematriculasAbertas,
                'total_matriculas_ativo' => $totalMatriculasAtivo,
            ],
        ];
    }
}
