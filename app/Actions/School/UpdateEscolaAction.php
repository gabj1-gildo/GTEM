<?php

namespace App\Actions\School;

use App\Models\Escola;

class UpdateEscolaAction
{
    public function execute(Escola $escola, array $data): Escola
    {
        $turnos = $data['turnos_disponiveis'] ?? $escola->turnos_disponiveis ?? [];
        $series = $data['series_disponiveis'] ?? $escola->series_disponiveis ?? [];

        $escola->update([
            'nome' => $data['nome'],
            'codigo_inep' => $data['codigo_inep'] ?? null,
            'rede' => $data['rede'],
            'telefone' => $data['telefone'] ?? null,
            'endereco' => $data['endereco'] ?? null,
            'turnos_disponiveis' => $turnos,
            'series_disponiveis' => $series,
            'turnos_atendidos' => implode(', ', $turnos),
            'series_atendidas' => implode(', ', $series),
            'status' => $data['status'] ?? $escola->status,
        ]);

        return $escola;
    }
}
