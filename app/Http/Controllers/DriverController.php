<?php

namespace App\Http\Controllers;

use App\Actions\Driver\CreateDriverAction;
use App\Actions\Driver\CreateEscalaAction;
use App\Actions\Driver\CreateMonitorAction;
use App\Actions\Driver\ListDriversAction;
use App\Actions\Driver\UpdateDriverAction;
use App\Actions\Driver\UpdateMonitorAction;
use App\Http\Requests\Driver\StoreDriverRequest;
use App\Http\Requests\Driver\StoreEscalaRequest;
use App\Http\Requests\Driver\StoreMonitorRequest;
use App\Http\Requests\Driver\UpdateDriverRequest;
use App\Http\Requests\Driver\UpdateMonitorRequest;
use App\Models\Escala;
use App\Models\Monitor;
use App\Models\Motorista;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DriverController extends Controller
{
    public function index(Request $request, ListDriversAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Drivers/Index', $data);
    }

    public function store(StoreDriverRequest $request, CreateDriverAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return redirect()->route('motoristas.index')
            ->with('success', 'Motorista cadastrado com sucesso!');
    }

    public function update(UpdateDriverRequest $request, Motorista $motorista, UpdateDriverAction $action): RedirectResponse
    {
        $action->execute($motorista, $request->validated());

        return redirect()->route('motoristas.index')
            ->with('success', 'Cadastro do motorista atualizado com sucesso!');
    }

    public function destroy(Motorista $motorista): RedirectResponse
    {
        $motorista->delete();

        return redirect()->route('motoristas.index')
            ->with('success', 'Motorista inativado com sucesso!');
    }

    public function storeMonitor(StoreMonitorRequest $request, CreateMonitorAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return redirect()->route('motoristas.index')
            ->with('success', 'Monitor cadastrado com sucesso!');
    }

    public function updateMonitor(UpdateMonitorRequest $request, Monitor $monitor, UpdateMonitorAction $action): RedirectResponse
    {
        $action->execute($monitor, $request->validated());

        return redirect()->route('motoristas.index')
            ->with('success', 'Cadastro do monitor atualizado com sucesso!');
    }

    public function destroyMonitor(Monitor $monitor): RedirectResponse
    {
        $novoStatus = $monitor->status === 'ATIVO' ? 'INATIVO' : 'ATIVO';
        $monitor->update(['status' => $novoStatus]);

        return redirect()->route('motoristas.index')
            ->with('success', "Monitor {$monitor->nome} marcado como {$novoStatus}!");
    }

    public function storeEscala(StoreEscalaRequest $request, CreateEscalaAction $action): RedirectResponse
    {
        $action->execute($request->validated());

        return redirect()->route('motoristas.index')
            ->with('success', 'Escala de serviço registrada com sucesso!');
    }

    public function destroyEscala(Escala $escala): RedirectResponse
    {
        $escala->delete();

        return redirect()->route('motoristas.index')
            ->with('success', 'Registro de escala cancelado!');
    }
}
