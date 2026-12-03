<?php

namespace App\Actions\School;

use App\Models\Escola;

class CreateEscolaAction
{
    public function execute(array $data): Escola
    {
        return Escola::create([
            'nome' => $data['nome'],
            'codigo_inep' => $data['codigo_inep'] ?? null,
            'rede' => $data['rede'],
            'telefone' => $data['telefone'] ?? null,
            'endereco' => $data['endereco'] ?? null,
            'turnos_disponiveis' => $data['turnos_disponiveis'] ?? ['MANHA', 'TARDE'],
            'series_disponiveis' => $data['series_disponiveis'] ?? [],
            'turnos_atendidos' => implode(', ', $data['turnos_disponiveis'] ?? []),
            'series_atendidas' => implode(', ', $data['series_disponiveis'] ?? []),
            'status' => $data['status'] ?? 'ATIVA',
        ]);
    }
}
