<?php

namespace App\Actions\AnoLetivo;

use App\Models\AnoLetivo;
use Illuminate\Support\Facades\DB;

class CreateAnoLetivoAction
{
    public function execute(array $data): AnoLetivo
    {
        return DB::transaction(function () use ($data) {
            $isAtivo = !empty($data['ativo']);

            if ($isAtivo) {
                AnoLetivo::query()->update(['ativo' => false]);
            }

            $anoLetivo = AnoLetivo::create([
                'ano' => (int) $data['ano'],
                'nome' => $data['nome'],
                'data_inicio' => $data['data_inicio'],
                'data_fim' => $data['data_fim'],
                'dias_letivos' => (int) ($data['dias_letivos'] ?? 200),
                'status' => $data['status'] ?? 'ABERTO',
                'ativo' => $isAtivo,
                'permite_rematricula' => !empty($data['permite_rematricula']),
            ]);

            if ($isAtivo) {
                session(['ano_letivo_selecionado' => $anoLetivo->ano]);
            }

            return $anoLetivo;
        });
    }
}
