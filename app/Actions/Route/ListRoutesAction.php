<?php

namespace App\Actions\Route;

use App\Models\Linha;
use App\Models\Motorista;
use App\Models\Veiculo;
use Illuminate\Http\Request;

class ListRoutesAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $tipo = $request->input('tipo');
        $ocupacaoFilter = $request->input('ocupacao');
        $anoLetivo = (int) ($request->input('ano_letivo') ?: session('ano_letivo_selecionado') ?: \App\Models\AnoLetivo::getAtivo()->ano);
        $user = $request->user();
        $linkedLinhaIds = $user?->getLinkedLinhaIds();

        $query = Linha::where('ano_letivo', $anoLetivo)
            ->with(['veiculo', 'motoristaTitular', 'bairros', 'escolas'])
            ->withCount(['matriculasTransporte as alunos_matriculados' => function ($q) use ($anoLetivo) {
                $q->where('ano_letivo', $anoLetivo)->where('status_vaga', 'ATIVA');
            }])
            ->withCount(['filasEspera as alunos_espera' => function ($q) use ($anoLetivo) {
                $q->where('ano_letivo', $anoLetivo)->where('status', 'AGUARDANDO');
            }]);

        if ($linkedLinhaIds !== null) {
            $query->whereIn('id', $linkedLinhaIds);
        }

        if (!empty($search)) {
            $cleanedPlate = str_replace('-', '', $search);
            $query->where(function ($q) use ($search, $cleanedPlate) {
                $q->where('nome', 'ilike', "%{$search}%")
                  ->orWhere('itinerario_fazendas_pontos', 'ilike', "%{$search}%")
                  ->orWhereHas('motoristaTitular', function ($mq) use ($search) {
                      $mq->where('nome', 'ilike', "%{$search}%");
                  })
                  ->orWhereHas('veiculo', function ($vq) use ($search, $cleanedPlate) {
                      $vq->where('placa', 'ilike', "%{$search}%")
                         ->orWhere('placa', 'ilike', "%{$cleanedPlate}%")
                         ->orWhere('modelo', 'ilike', "%{$search}%");
                  })
                  ->orWhereHas('bairros', function ($bq) use ($search) {
                      $bq->where('nome', 'ilike', "%{$search}%");
                  })
                  ->orWhereHas('escolas', function ($eq) use ($search) {
                      $eq->where('nome', 'ilike', "%{$search}%");
                  });
            });
        }

        if (!empty($tipo)) {
            $query->where('tipo_itinerario', $tipo);
        }

        $routesCollection = $query->orderBy('nome', 'asc')->get()->map(function ($linha) {
            $capacidade = $linha->veiculo?->capacidade_passageiros ?? 30;
            $ocupados = $linha->alunos_matriculados;
            $vagasRestantes = max(0, $capacidade - $ocupados);
            $percentual = $capacidade > 0 ? min(100, round(($ocupados / $capacidade) * 100)) : 0;
            $isLotada = $ocupados >= $capacidade;

            return [
                'id' => $linha->id,
                'nome' => $linha->nome,
                'tipo_itinerario' => $linha->tipo_itinerario,
                'turno' => $linha->turno,
                'km_estimada' => $linha->km_estimada,
                'itinerario_fazendas_pontos' => $linha->itinerario_fazendas_pontos,
                'observacoes' => $linha->observacoes,
                'bairros' => $linha->bairros->map(fn ($b) => [
                    'id' => $b->id,
                    'nome' => $b->nome,
                    'tipo' => $b->tipo,
                    'sentido' => $b->pivot->sentido ?? 'AMBOS',
                ]),
                'escolas' => $linha->escolas->map(fn ($e) => [
                    'id' => $e->id,
                    'nome' => $e->nome,
                    'rede' => $e->rede,
                ]),
                'veiculo' => $linha->veiculo ? [
                    'id' => $linha->veiculo->id,
                    'placa' => $linha->veiculo->placa,
                    'modelo' => $linha->veiculo->modelo,
                    'capacidade' => $linha->veiculo->capacidade_passageiros,
                    'status' => $linha->veiculo->status,
                ] : null,
                'motorista' => $linha->motoristaTitular ? [
                    'id' => $linha->motoristaTitular->id,
                    'nome' => $linha->motoristaTitular->nome,
                    'cnh' => $linha->motoristaTitular->numero_cnh,
                    'validade_cnh' => $linha->motoristaTitular->validade_cnh?->format('d/m/Y'),
                ] : null,
                'capacidade' => $capacidade,
                'alunos_matriculados' => $ocupados,
                'alunos_espera' => $linha->alunos_espera,
                'vagas_restantes' => $vagasRestantes,
                'percentual_ocupacao' => $percentual,
                'is_lotada' => $isLotada,
            ];
        });

        if ($ocupacaoFilter === 'LOTADA') {
            $routesCollection = $routesCollection->filter(fn ($r) => $r['is_lotada'])->values();
        } elseif ($ocupacaoFilter === 'DISPONIVEL') {
            $routesCollection = $routesCollection->filter(fn ($r) => !$r['is_lotada'])->values();
        }

        // Estatísticas para o topo
        $statsCacheKey = "linhas_header_stats_{$anoLetivo}_" . ($linkedLinhaIds ? implode('_', $linkedLinhaIds) : 'all');
        $headerStats = \Illuminate\Support\Facades\Cache::remember($statsCacheKey, 60, function () use ($anoLetivo, $linkedLinhaIds) {
            $query = Linha::where('ano_letivo', $anoLetivo);
            if ($linkedLinhaIds !== null) {
                $query->whereIn('id', $linkedLinhaIds);
            }
            $counts = $query->selectRaw("
                COUNT(*) as total,
                COUNT(CASE WHEN tipo_itinerario = 'RURAL' THEN 1 END) as rurais,
                COUNT(CASE WHEN tipo_itinerario = 'URBANO' THEN 1 END) as urbanas
            ")->first();

            return [
                'total' => (int) ($counts->total ?? 0),
                'rurais' => (int) ($counts->rurais ?? 0),
                'urbanas' => (int) ($counts->urbanas ?? 0),
            ];
        });

        $lotadas = $routesCollection->where('is_lotada', true)->count();
        $rotasAnoAnteriorCount = Linha::where('ano_letivo', $anoLetivo - 1)->count();

        // Opções para o modal de cadastro/edição (com cache local)
        $options = \Illuminate\Support\Facades\Cache::remember('linhas_modal_options_arr', 300, function () {
            return [
                'veiculos' => Veiculo::select('id', 'placa', 'modelo', 'tipo', 'capacidade_passageiros')
                    ->orderBy('placa')
                    ->get()
                    ->toArray(),
                'motoristas' => Motorista::select('id', 'nome', 'categoria_cnh')
                    ->where('status', 'ATIVO')
                    ->orderBy('nome')
                    ->get()
                    ->toArray(),
                'bairros' => \App\Models\BairroComunidade::select('id', 'nome', 'zona')
                    ->orderBy('nome')
                    ->get()
                    ->toArray(),
                'escolas' => \App\Models\Escola::select('id', 'nome', 'rede')
                    ->orderBy('nome')
                    ->get()
                    ->toArray(),
            ];
        });

        return [
            'routes' => $routesCollection,
            'filters' => [
                'search' => $search,
                'tipo' => $tipo,
                'ocupacao' => $ocupacaoFilter,
                'ano_letivo' => $anoLetivo,
            ],
            'stats' => [
                'total' => $headerStats['total'],
                'rurais' => $headerStats['rurais'],
                'urbanas' => $headerStats['urbanas'],
                'lotadas' => $lotadas,
                'ano_letivo' => $anoLetivo,
                'rotas_ano_anterior_count' => $rotasAnoAnteriorCount,
            ],
            'options' => $options,
        ];
    }
}
