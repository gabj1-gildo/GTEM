<?php

namespace App\Http\Controllers;

use App\Actions\Escala\GenerateEscalaPlanningAction;
use App\Actions\Escala\ListEscalaPlanningAction;
use App\Actions\Escala\SubstituteDriverEscalaAction;
use App\Http\Requests\Escala\GeneratePlanningRequest;
use App\Http\Requests\Escala\SubstituteDriverRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EscalaPlanningController extends Controller
{
    public function index(Request $request, ListEscalaPlanningAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Escalas/Planejamento', $data);
    }

    public function gerar(GeneratePlanningRequest $request, GenerateEscalaPlanningAction $action): RedirectResponse
    {
        $res = $action->execute($request->validated());

        return redirect()->back()
            ->with('success', "Planejamento gerado com sucesso! {$res['total_geradas']} escalas planejadas em {$res['total_dias']} dias ({$res['total_substitutos']} substituições automáticas necessárias).");
    }

    public function substituir(SubstituteDriverRequest $request, SubstituteDriverEscalaAction $action): RedirectResponse
    {
        $res = $action->execute($request->validated());

        return redirect()->back()
            ->with('success', "Escala atualizada com sucesso ({$res['total_escalas_atualizadas']} escala(s) afetada(s))!");
    }
}
