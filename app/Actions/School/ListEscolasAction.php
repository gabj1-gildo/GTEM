<?php

namespace App\Actions\School;

use App\Models\BairroComunidade;
use App\Models\Escola;
use App\Models\Linha;
use Illuminate\Http\Request;

class ListEscolasAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $rede = $request->input('rede');
        $status = $request->input('status');

        $query = Escola::query()
            ->withCount('alunos')
            ->with('linhas:id,nome,tipo_itinerario');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nome', 'ilike', "%{$search}%")
                  ->orWhere('codigo_inep', 'ilike', "%{$search}%")
                  ->orWhere('endereco', 'ilike', "%{$search}%");
            });
        }

        if ($rede) {
            $query->where('rede', $rede);
        }

        if ($status) {
            $query->where('status', $status);
        }

        $escolas = $query->orderBy('nome')->paginate(12)->withQueryString();

        $stats = \Illuminate\Support\Facades\Cache::remember('escolas_global_stats', 60, function () {
            $escolaCounts = Escola::selectRaw("
                COUNT(*) as total_escolas,
                COUNT(CASE WHEN status = 'ATIVA' THEN 1 END) as escolas_ativas,
                COUNT(CASE WHEN rede = 'MUNICIPAL' THEN 1 END) as rede_municipal,
                COUNT(CASE WHEN rede = 'ESTADUAL' THEN 1 END) as rede_estadual
            ")->first();

            return [
                'total_escolas' => (int) ($escolaCounts->total_escolas ?? 0),
                'escolas_ativas' => (int) ($escolaCounts->escolas_ativas ?? 0),
                'rede_municipal' => (int) ($escolaCounts->rede_municipal ?? 0),
                'rede_estadual' => (int) ($escolaCounts->rede_estadual ?? 0),
                'total_bairros' => BairroComunidade::count(),
            ];
        });

        $bairros = \Illuminate\Support\Facades\Cache::remember('options_bairros_list_arr', 300, function () {
            return BairroComunidade::select('id', 'nome', 'zona')->orderBy('nome')->get()->toArray();
        });

        $linhas = \Illuminate\Support\Facades\Cache::remember('options_linhas_list_arr', 300, function () {
            return Linha::select('id', 'nome', 'tipo_itinerario')->orderBy('nome')->get()->toArray();
        });

        return [
            'escolas' => $escolas,
            'filters' => [
                'search' => $search,
                'rede' => $rede,
                'status' => $status,
            ],
            'stats' => $stats,
            'bairros' => $bairros,
            'linhas' => $linhas,
        ];
    }
}
