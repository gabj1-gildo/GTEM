<?php

namespace App\Actions\Route;

use App\Models\Linha;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class CreateRouteAction
{
    public function execute(array $data): Linha
    {
        return DB::transaction(function () use ($data) {
            $data['nome'] = mb_strtoupper(trim($data['nome']), 'UTF-8');
            $data['ano_letivo'] = (int) ($data['ano_letivo'] ?? session('ano_letivo_selecionado') ?? 2026);
            $bairros = $data['bairros'] ?? [];
            $escolas = $data['escolas'] ?? [];
            unset($data['bairros'], $data['escolas']);

            $linha = Linha::create($data);

            if (!empty($bairros)) {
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

            if (!empty($escolas)) {
                $linha->escolas()->sync($escolas);
            }

            AuditService::log(
                'Rotas',
                'CRIOU',
                $linha->id,
                "Cadastrou a rota {$linha->nome} (Turno: {$linha->turno}, Tipo: {$linha->tipo_itinerario}).",
                null,
                $linha->load(['bairros', 'escolas', 'veiculo', 'motoristaTitular'])->toArray()
            );

            return $linha;
        });
    }
}
