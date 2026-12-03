<?php

namespace App\Actions\Route;

use App\Models\Linha;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class UpdateRouteAction
{
    public function execute(Linha $linha, array $data): Linha
    {
        return DB::transaction(function () use ($linha, $data) {
            $before = $linha->load(['bairros', 'escolas', 'veiculo', 'motoristaTitular'])->toArray();

            $data['nome'] = mb_strtoupper(trim($data['nome']), 'UTF-8');
            $bairros = $data['bairros'] ?? null;
            $escolas = $data['escolas'] ?? null;
            unset($data['bairros'], $data['escolas']);

            $linha->update($data);

            if ($bairros !== null) {
                $syncBairros = [];
                foreach ($bairros as $item) {
                    $bId = is_array($item) ? ($item['bairro_id'] ?? null) : $item;
                    $sentido = is_array($item) ? ($item['sentido'] ?? 'AMBOS') : 'AMBOS';
                    if ($bId) {
                        $syncBairros[$bId] = [
                            'turno' => $linha->turno,
                            'sentido' => $sentido,
                        ];
                    }
                }
                $linha->bairros()->sync($syncBairros);
            }

            if ($escolas !== null) {
                $linha->escolas()->sync($escolas);
            }

            $after = $linha->fresh()->load(['bairros', 'escolas', 'veiculo', 'motoristaTitular']);

            AuditService::log(
                'Rotas',
                'ATUALIZOU',
                $linha->id,
                "Atualizou a rota {$linha->nome} (Turno: {$linha->turno}).",
                $before,
                $after->toArray()
            );

            return $after;
        });
    }
}
