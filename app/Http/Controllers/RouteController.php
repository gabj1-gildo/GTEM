<?php

namespace App\Http\Controllers;

use App\Actions\Route\CreateRouteAction;
use App\Actions\Route\GetRouteDetailsAction;
use App\Actions\Route\ListRoutesAction;
use App\Actions\Route\UpdateRouteAction;
use App\Http\Requests\Route\StoreRouteRequest;
use App\Http\Requests\Route\UpdateRouteRequest;
use App\Models\Linha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RouteController extends Controller
{
    public function index(Request $request, ListRoutesAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Routes/Index', $data);
    }

    public function store(StoreRouteRequest $request, CreateRouteAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return redirect()->route('linhas.index')
            ->with('success', 'Linha de transporte cadastrada com sucesso!');
    }

    public function show(Linha $linha, GetRouteDetailsAction $action): JsonResponse
    {
        return response()->json($action->execute($linha));
    }

    public function update(UpdateRouteRequest $request, Linha $linha, UpdateRouteAction $action): RedirectResponse
    {
        $action->execute($linha, $request->validated());

        return redirect()->route('linhas.index')
            ->with('success', 'Linha atualizada com sucesso!');
    }

    public function destroy(Linha $linha): RedirectResponse
    {
        $ativosCount = $linha->matriculasTransporte()->where('status_vaga', 'ATIVA')->count();

        if ($ativosCount > 0) {
            return back()->with('error', "Não é possível inativar a rota {$linha->nome} porque ela possui {$ativosCount} estudante(s) com matrícula ativa. Remaneje os estudantes para outra rota antes de inativar.");
        }

        $snapshot = $linha->toArray();
        $linha->delete();

        \App\Services\AuditService::log(
            'Rotas',
            'INATIVOU',
            $linha->id,
            "Inativou a rota {$linha->nome} (Turno: {$linha->turno}).",
            $snapshot,
            null
        );

        return redirect()->route('linhas.index')
            ->with('success', "Linha {$linha->nome} inativada com sucesso!");
    }

    public function clonarAno(Request $request, \App\Actions\Route\CloneRoutesForNewYearAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'ano_origem' => ['required', 'integer'],
            'ano_destino' => ['required', 'integer', 'different:ano_origem'],
            'linha_ids' => ['nullable', 'array'],
            'linha_ids.*' => ['integer'],
        ]);

        $result = $action->execute(
            (int) $validated['ano_origem'],
            (int) $validated['ano_destino'],
            $validated['linha_ids'] ?? null
        );

        return redirect()->route('linhas.index')
            ->with('success', "Foram clonadas {$result['clonadas']} rotas com sucesso para o Ano Letivo {$validated['ano_destino']}!");
    }
}
