<?php

namespace App\Http\Controllers;

use App\Actions\Bairro\CreateBairroAction;
use App\Actions\Bairro\DeleteBairroAction;
use App\Actions\Bairro\ListBairrosAction;
use App\Actions\Bairro\UpdateBairroAction;
use App\Http\Requests\Bairro\StoreBairroRequest;
use App\Http\Requests\Bairro\UpdateBairroRequest;
use App\Models\BairroComunidade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BairroController extends Controller
{
    public function index(Request $request, ListBairrosAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Bairros/Index', $data);
    }

    public function store(StoreBairroRequest $request, CreateBairroAction $action): RedirectResponse
    {
        $bairro = $action->execute($request->validated());

        return redirect()->route('bairros.index')
            ->with('success', "Comunidade/Bairro '{$bairro->nome}' cadastrado com sucesso!");
    }

    public function update(UpdateBairroRequest $request, BairroComunidade $bairro, UpdateBairroAction $action): RedirectResponse
    {
        $bairro = $action->execute($bairro, $request->validated());

        return redirect()->route('bairros.index')
            ->with('success', "Comunidade/Bairro '{$bairro->nome}' atualizado com sucesso!");
    }

    public function destroy(BairroComunidade $bairro, DeleteBairroAction $action): RedirectResponse
    {
        try {
            $action->execute($bairro);

            return redirect()->route('bairros.index')
                ->with('success', 'Comunidade/Bairro excluído com sucesso.');
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
