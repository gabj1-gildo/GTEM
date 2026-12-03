<?php

namespace App\Actions\AnoLetivo;

use App\Models\AnoLetivo;
use Illuminate\Support\Facades\DB;

class UpdateAnoLetivoAction
{
    public function execute(AnoLetivo $anoLetivo, array $data): AnoLetivo
    {
        return DB::transaction(function () use ($anoLetivo, $data) {
            $isAtivo = !empty($data['ativo']);

            if ($isAtivo && !$anoLetivo->ativo) {
                AnoLetivo::where('id', '!=', $anoLetivo->id)->update(['ativo' => false]);
                session(['ano_letivo_selecionado' => $anoLetivo->ano]);
            }

            $anoLetivo->update([
                'nome' => $data['nome'],
                'data_inicio' => $data['data_inicio'],
                'data_fim' => $data['data_fim'],
                'dias_letivos' => (int) ($data['dias_letivos'] ?? 200),
                'status' => $data['status'] ?? $anoLetivo->status,
                'ativo' => $isAtivo,
                'permite_rematricula' => !empty($data['permite_rematricula']),
            ]);

            return $anoLetivo->fresh();
        });
    }
}
