<?php

namespace App\Actions\Bairro;

use App\Models\BairroComunidade;
use Illuminate\Http\Request;

class ListBairrosAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $zona = $request->input('zona');

        $query = BairroComunidade::query()
            ->with(['linhas:id,nome,turno,tipo_itinerario'])
            ->withCount('linhas');

        if (!empty($search)) {
            $query->where('nome', 'ilike', "%{$search}%");
        }

        if (!empty($zona)) {
            $query->where('zona', $zona);
        }

        $bairros = $query->orderBy('zona', 'asc')
            ->orderBy('nome', 'asc')
            ->paginate(15)
            ->withQueryString();

        // KPIs
        $total = BairroComunidade::count();
        $urbanos = BairroComunidade::where('zona', 'URBANA')->count();
        $rurais = BairroComunidade::where('zona', 'RURAL')->count();
        $atendidos = BairroComunidade::has('linhas')->count();

        return [
            'bairros' => $bairros,
            'filters' => [
                'search' => $search,
                'zona' => $zona,
            ],
            'stats' => [
                'total' => $total,
                'urbanos' => $urbanos,
                'rurais' => $rurais,
                'atendidos' => $atendidos,
            ],
        ];
    }
}
