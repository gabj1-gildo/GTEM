<?php

namespace App\Http\Controllers;

use App\Actions\AnoLetivo\CreateAnoLetivoAction;
use App\Actions\AnoLetivo\ListAnosLetivosAction;
use App\Actions\AnoLetivo\SetAnoLetivoAtivoAction;
use App\Actions\AnoLetivo\ToggleRematriculaAction;
use App\Actions\AnoLetivo\UpdateAnoLetivoAction;
use App\Http\Requests\AnoLetivo\StoreAnoLetivoRequest;
use App\Http\Requests\AnoLetivo\UpdateAnoLetivoRequest;
use App\Models\AnoLetivo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnoLetivoController extends Controller
{
    public function index(ListAnosLetivosAction $action): Response
    {
        return Inertia::render('AnosLetivos/Index', $action->execute());
    }

    public function store(StoreAnoLetivoRequest $request, CreateAnoLetivoAction $action): RedirectResponse
    {
        $anoLetivo = $action->execute($request->validated());

        return redirect()->route('anos-letivos.index')
            ->with('success', "Ano Letivo {$anoLetivo->ano} cadastrado com sucesso!");
    }

    public function update(UpdateAnoLetivoRequest $request, AnoLetivo $anoLetivo, UpdateAnoLetivoAction $action): RedirectResponse
    {
        $action->execute($anoLetivo, $request->validated());

        return redirect()->route('anos-letivos.index')
            ->with('success', "Ano Letivo {$anoLetivo->ano} atualizado com sucesso!");
    }

    public function tornarAtivo(AnoLetivo $anoLetivo, SetAnoLetivoAtivoAction $action): RedirectResponse
    {
        $action->execute($anoLetivo);

        return back()->with('success', "Ano Letivo {$anoLetivo->ano} definido como ATIVO oficial!");
    }

    public function toggleRematricula(AnoLetivo $anoLetivo, ToggleRematriculaAction $action): RedirectResponse
    {
        $atualizado = $action->execute($anoLetivo);
        $statusTexto = $atualizado->permite_rematricula ? 'aberto' : 'encerrado';

        return back()->with('success', "Período de rematrícula do Ano Letivo {$anoLetivo->ano} foi {$statusTexto}!");
    }

    public function selecionar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ano' => ['required', 'integer', 'exists:anos_letivos,ano'],
        ]);

        $ano = (int) $validated['ano'];
        $request->session()->put('ano_letivo_selecionado', $ano);

        $referer = $request->headers->get('referer');
        if ($referer) {
            $urlParts = parse_url($referer);
            parse_str($urlParts['query'] ?? '', $queryParams);

            if (isset($queryParams['ano_letivo'])) {
                $queryParams['ano_letivo'] = $ano;
                $newQuery = http_build_query($queryParams);
                $redirectUrl = ($urlParts['path'] ?? '/') . ($newQuery ? '?' . $newQuery : '');
                return redirect($redirectUrl);
            }
        }

        return back();
    }
}
