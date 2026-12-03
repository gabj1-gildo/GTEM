<?php

namespace App\Http\Controllers;

use App\Actions\Abastecimento\CreateAbastecimentoAction;
use App\Actions\Abastecimento\DeleteAbastecimentoAction;
use App\Actions\Abastecimento\ListAbastecimentosAction;
use App\Actions\Abastecimento\UpdateAbastecimentoAction;
use App\Http\Requests\Abastecimento\StoreAbastecimentoRequest;
use App\Http\Requests\Abastecimento\UpdateAbastecimentoRequest;
use App\Models\Abastecimento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AbastecimentoController extends Controller
{
    public function index(Request $request, ListAbastecimentosAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Abastecimentos/Index', $data);
    }

    public function store(StoreAbastecimentoRequest $request, CreateAbastecimentoAction $action): RedirectResponse
    {
        $validated = $request->validated();
        $linked = $request->user()?->getLinkedVeiculoIds();
        if ($linked !== null && !in_array((int) $validated['veiculo_id'], $linked)) {
            abort(403, 'Acesso não autorizado: você só pode registrar abastecimentos para veículos da sua escala.');
        }

        $action->execute($validated);

        return redirect()->route('abastecimentos.index')
            ->with('success', 'Abastecimento registrado com sucesso!');
    }

    public function update(
        UpdateAbastecimentoRequest $request,
        Abastecimento $abastecimento,
        UpdateAbastecimentoAction $action
    ): RedirectResponse {
        $action->execute($abastecimento, $request->validated());

        return redirect()->route('abastecimentos.index')
            ->with('success', 'Registro de abastecimento atualizado com sucesso!');
    }

    public function destroy(Abastecimento $abastecimento, DeleteAbastecimentoAction $action): RedirectResponse
    {
        $action->execute($abastecimento);

        return redirect()->route('abastecimentos.index')
            ->with('success', 'Registro de abastecimento removido com sucesso!');
    }
}
