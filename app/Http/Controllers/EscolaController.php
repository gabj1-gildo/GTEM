<?php

namespace App\Http\Controllers;

use App\Actions\School\CreateEscolaAction;
use App\Actions\School\DeleteEscolaAction;
use App\Actions\School\ListEscolasAction;
use App\Actions\School\UpdateEscolaAction;
use App\Http\Requests\School\StoreEscolaRequest;
use App\Http\Requests\School\UpdateEscolaRequest;
use App\Models\BairroComunidade;
use App\Models\Escola;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EscolaController extends Controller
{
    public function index(Request $request, ListEscolasAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Schools/Index', $data);
    }

    public function store(StoreEscolaRequest $request, CreateEscolaAction $action): RedirectResponse
    {
        $escola = $action->execute($request->validated());

        return redirect()->route('escolas.index')
            ->with('success', "Escola {$escola->nome} cadastrada com sucesso!");
    }

    public function update(UpdateEscolaRequest $request, Escola $escola, UpdateEscolaAction $action): RedirectResponse
    {
        $action->execute($escola, $request->validated());

        return redirect()->route('escolas.index')
            ->with('success', "Escola {$escola->nome} atualizada com sucesso!");
    }

    public function destroy(Escola $escola, DeleteEscolaAction $action): RedirectResponse
    {
        try {
            $action->execute($escola);
            return redirect()->route('escolas.index')
                ->with('success', 'Escola removida com sucesso!');
        } catch (Exception $e) {
            return redirect()->route('escolas.index')
                ->with('error', $e->getMessage());
        }
    }

    public function listarBairros(): JsonResponse
    {
        $bairros = BairroComunidade::orderBy('nome')->get();

        return response()->json($bairros);
    }
}
