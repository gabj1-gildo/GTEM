<?php

namespace App\Actions\Route;

use App\Models\Linha;
use App\Services\AuditService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CloneRoutesForNewYearAction
{
    /**
     * Clona a infraestrutura de rotas de um ano letivo para o outro,
     * criando uma nova versão independente para o ano de destino.
     *
     * @param int $anoOrigem Ano de onde as rotas serão copiadas (ex: 2026)
     * @param int $anoDestino Ano de destino que receberá as novas versões (ex: 2027)
     * @param int[]|null $linhaIds Lista opcional de IDs de rotas específicas
     * @return array{clonadas: int, ignoradas: int, rotas: Linha[]}
     */
    public function execute(int $anoOrigem, int $anoDestino, ?array $linhaIds = null): array
    {
        return DB::transaction(function () use ($anoOrigem, $anoDestino, $linhaIds) {
            $rotasQuery = Linha::where('ano_letivo', $anoOrigem)
                ->with(['bairros', 'escolas']);

            if (!empty($linhaIds)) {
                $rotasQuery->whereIn('id', $linhaIds);
            }

            $rotasOrigem = $rotasQuery->get();
            $clonadas = 0;
            $ignoradas = 0;
            $novasRotas = [];

            foreach ($rotasOrigem as $rota) {
                // Evita duplicidade se a rota já tiver sido criada para o ano destino
                $jaExiste = Linha::where('ano_letivo', $anoDestino)
                    ->where('nome', $rota->nome)
                    ->where('turno', $rota->turno)
                    ->exists();

                if ($jaExiste) {
                    $ignoradas++;
                    continue;
                }

                $novaLinha = Linha::create([
                    'nome' => $rota->nome,
                    'tipo_itinerario' => $rota->tipo_itinerario,
                    'turno' => $rota->turno,
                    'ano_letivo' => $anoDestino,
                    'km_estimada' => $rota->km_estimada,
                    'veiculo_id' => $rota->veiculo_id,
                    'motorista_titular_id' => $rota->motorista_titular_id,
                    'monitor_titular_id' => $rota->monitor_titular_id,
                    'itinerario_fazendas_pontos' => $rota->itinerario_fazendas_pontos,
                    'observacoes' => $rota->observacoes,
                    'linha_origem_id' => $rota->id,
                ]);

                // Clona bairros/comunidades vinculados com dados de pivô
                if ($rota->bairros->isNotEmpty()) {
                    $syncBairros = [];
                    foreach ($rota->bairros as $bairro) {
                        $syncBairros[$bairro->id] = [
                            'turno' => $bairro->pivot->turno ?? $novaLinha->turno,
                            'sentido' => $bairro->pivot->sentido ?? 'AMBOS',
                        ];
                    }
                    $novaLinha->bairros()->sync($syncBairros);
                }

                // Clona escolas vinculadas
                if ($rota->escolas->isNotEmpty()) {
                    $novaLinha->escolas()->sync($rota->escolas->pluck('id')->toArray());
                }

                AuditService::log(
                    'Rotas',
                    'CLONOU_ANO',
                    $novaLinha->id,
                    "Clonou a versão da rota {$novaLinha->nome} ({$novaLinha->turno}) de {$anoOrigem} para o Ano Letivo {$anoDestino}.",
                    ['linha_origem_id' => $rota->id, 'ano_origem' => $anoOrigem],
                    $novaLinha->toArray()
                );

                $novasRotas[] = $novaLinha;
                $clonadas++;
            }

            // Invalida caches de listas de opções de rotas
            Cache::forget('options_linhas_list_arr');
            Cache::forget('linhas_modal_options_arr');
            Cache::forget('students_page_options_arr_all');

            return [
                'clonadas' => $clonadas,
                'ignoradas' => $ignoradas,
                'rotas' => $novasRotas,
            ];
        });
    }
}

