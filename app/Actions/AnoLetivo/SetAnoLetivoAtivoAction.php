<?php

namespace App\Actions\AnoLetivo;

use App\Models\AnoLetivo;
use Illuminate\Support\Facades\DB;

class SetAnoLetivoAtivoAction
{
    public function execute(AnoLetivo $anoLetivo): AnoLetivo
    {
        return DB::transaction(function () use ($anoLetivo) {
            // Desativa todos os outros anos
            AnoLetivo::query()->update(['ativo' => false]);

            // Define o ano selecionado como ativo
            $anoLetivo->update(['ativo' => true]);

            // Atualiza imediatamente a sessão do operador
            session(['ano_letivo_selecionado' => $anoLetivo->ano]);

            \Illuminate\Support\Facades\Cache::forget('options_linhas_list_arr');
            \Illuminate\Support\Facades\Cache::forget('linhas_modal_options_arr');
            \Illuminate\Support\Facades\Cache::forget('shared_anos_letivos_arr');

            return $anoLetivo->fresh();
        });
    }
}
