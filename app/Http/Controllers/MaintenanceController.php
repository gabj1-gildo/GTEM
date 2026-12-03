<?php

namespace App\Http\Controllers;

use App\Actions\Maintenance\CreateMaintenanceAction;
use App\Actions\Maintenance\ListMaintenancesAction;
use App\Actions\Maintenance\RecordOilChangeAction;
use App\Http\Requests\Maintenance\RecordOilChangeRequest;
use App\Http\Requests\Maintenance\StoreMaintenanceRequest;
use App\Models\OrdemManutencao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceController extends Controller
{
    public function index(Request $request, ListMaintenancesAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Maintenance/Index', $data);
    }

    public function store(StoreMaintenanceRequest $request, CreateMaintenanceAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return redirect()->route('manutencoes.index')
            ->with('success', 'Ordem de manutenção cadastrada com sucesso!');
    }

    public function trocaOleo(RecordOilChangeRequest $request, RecordOilChangeAction $action): RedirectResponse
    {
        $result = $action->execute($request->validated());

        return redirect()->route('manutencoes.index')
            ->with('success', "Troca de óleo do veículo {$result['veiculo']->placa} registrada! Próxima troca aos {$result['proxima_troca_km']} KM.");
    }

    public function destroy(OrdemManutencao $manutencao): RedirectResponse
    {
        $manutencao->delete();

        return redirect()->route('manutencoes.index')
            ->with('success', 'Ordem de manutenção removida com sucesso!');
    }
}
