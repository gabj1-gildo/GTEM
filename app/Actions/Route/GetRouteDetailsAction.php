<?php

namespace App\Actions\Route;

use App\Models\Linha;

class GetRouteDetailsAction
{
    public function execute(Linha $linha): array
    {
        $anoLetivo = (int) (session('ano_letivo_selecionado') ?: \App\Models\AnoLetivo::getAtivo()->ano);

        $linha->load([
            'veiculo',
            'motoristaTitular',
            'matriculasTransporte' => function ($q) use ($anoLetivo) {
                $q->where('ano_letivo', $anoLetivo)
                  ->where('status_vaga', 'ATIVA')
                  ->with(['aluno.responsavel', 'escola'])
                  ->orderBy('ponto_embarque');
            },
            'filasEspera' => function ($q) use ($anoLetivo) {
                $q->where('ano_letivo', $anoLetivo)
                  ->where('status', 'AGUARDANDO')
                  ->with(['aluno.responsavel', 'escola'])
                  ->orderBy('posicao');
            },
        ]);

        $capacidade = $linha->veiculo?->capacidade_passageiros ?? 30;
        $totalAlunos = $linha->matriculasTransporte->count();
        $totalEspera = $linha->filasEspera->count();
        $percentual = $capacidade > 0 ? min(100, round(($totalAlunos / $capacidade) * 100)) : 0;

        return [
            'linha' => $linha,
            'capacidade' => $capacidade,
            'total_alunos' => $totalAlunos,
            'total_espera' => $totalEspera,
            'percentual_ocupacao' => $percentual,
            'is_lotada' => $totalAlunos >= $capacidade,
        ];
    }
}
