<?php

namespace App\Http\Controllers;

use App\Actions\Vehicle\CreateVehicleAction;
use App\Actions\Vehicle\GetVehicleDetailsAction;
use App\Actions\Vehicle\ListVehiclesAction;
use App\Actions\Vehicle\UpdateVehicleAction;
use App\Http\Requests\Vehicle\StoreVehicleRequest;
use App\Http\Requests\Vehicle\UpdateVehicleRequest;
use App\Models\Veiculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VehicleController extends Controller
{
    public function index(Request $request, ListVehiclesAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Vehicles/Index', $data);
    }

    public function store(StoreVehicleRequest $request, CreateVehicleAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return redirect()->route('veiculos.index')
            ->with('success', 'Veículo cadastrado com sucesso!');
    }

    public function show(Request $request, Veiculo $veiculo, GetVehicleDetailsAction $action): JsonResponse
    {
        $linked = $request->user()?->getLinkedVeiculoIds();
        if ($linked !== null && !in_array($veiculo->id, $linked)) {
            abort(403, 'Acesso não autorizado aos dados deste veículo.');
        }

        return response()->json($action->execute($veiculo));
    }

    public function update(UpdateVehicleRequest $request, Veiculo $veiculo, UpdateVehicleAction $action): RedirectResponse
    {
        $action->execute($veiculo, $request->validated());

        return redirect()->route('veiculos.index')
            ->with('success', 'Veículo atualizado com sucesso!');
    }

    public function destroy(Veiculo $veiculo): RedirectResponse
    {
        $veiculo->delete();

        return redirect()->route('veiculos.index')
            ->with('success', 'Veículo inativado com sucesso!');
    }
}
