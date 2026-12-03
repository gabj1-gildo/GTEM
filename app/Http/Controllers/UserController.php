<?php

namespace App\Http\Controllers;

use App\Actions\User\ListUsersAction;
use App\Actions\User\StoreUserAction;
use App\Actions\User\ToggleUserStatusAction;
use App\Actions\User\UpdateUserAction;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request, ListUsersAction $action): Response
    {
        return Inertia::render('Users/Index', $action->execute($request));
    }

    public function store(StoreUserRequest $request, StoreUserAction $action): RedirectResponse
    {
        $user = $action->execute($request->validated());

        return redirect()->route('usuarios.index')
            ->with('success', "Operador {$user->name} cadastrado com sucesso!");
    }

    public function update(UpdateUserRequest $request, User $usuario, UpdateUserAction $action): RedirectResponse
    {
        $action->execute($usuario, $request->validated());

        return redirect()->route('usuarios.index')
            ->with('success', "Cadastro de {$usuario->name} atualizado com sucesso!");
    }

    public function toggleStatus(User $usuario, ToggleUserStatusAction $action): RedirectResponse
    {
        $result = $action->execute($usuario);

        return redirect()->route('usuarios.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function terminateSession(User $usuario, \App\Actions\User\TerminateUserSessionAction $action): RedirectResponse
    {
        $result = $action->execute($usuario);

        if (!empty($result['is_self'])) {
            return redirect()->route('login')
                ->with('success', 'Sua sessão foi encerrada com sucesso.');
        }

        return redirect()->route('usuarios.index')
            ->with($result['ok'] ? 'success' : 'warning', $result['message']);
    }

    public function destroy(User $usuario, ToggleUserStatusAction $action): RedirectResponse
    {
        return $this->toggleStatus($usuario, $action);
    }
}
