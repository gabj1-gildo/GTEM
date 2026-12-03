<?php

namespace App\Http\Controllers;

use App\Actions\User\AcceptInvitationAction;
use App\Actions\User\CreateInvitationAction;
use App\Actions\User\RevokeInvitationAction;
use App\Models\UserInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserInvitationController extends Controller
{
    public function store(Request $request, CreateInvitationAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'role' => ['required', 'string', 'in:admin,gestor_frota,atendente,motorista,monitor'],
            'dias_validade' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $invitation = $action->execute($validated, auth()->id());
        $inviteUrl = url("/convite/{$invitation->token}");

        return redirect()->back()->with([
            'success' => "Convite gerado com sucesso para {$invitation->email}!",
            'convite_gerado' => [
                'email' => $invitation->email,
                'role' => $invitation->role,
                'url' => $inviteUrl,
                'expires_at' => $invitation->expires_at->format('d/m/Y H:i'),
            ],
        ]);
    }

    public function destroy(UserInvitation $convite, RevokeInvitationAction $action): RedirectResponse
    {
        $action->execute($convite);

        return redirect()->back()->with('success', 'Convite revogado com sucesso.');
    }

    public function showAcceptForm(string $token): Response|RedirectResponse
    {
        $invitation = UserInvitation::where('token', $token)->first();

        if (!$invitation || !$invitation->isValid()) {
            return redirect()->route('login')->with('error', 'Este convite é inválido, já foi aceito ou expirou. Solicite um novo convite ao administrador do sistema.');
        }

        return Inertia::render('Auth/AcceptInvitation', [
            'token' => $token,
            'email' => $invitation->email,
            'name' => $invitation->name,
            'role' => $invitation->role,
            'expires_at' => $invitation->expires_at->format('d/m/Y H:i'),
        ]);
    }

    public function accept(Request $request, string $token, AcceptInvitationAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'cpf' => ['nullable', 'string', 'max:14'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        $user = $action->execute($token, $validated);

        return redirect()->route('dashboard')->with('success', "Bem-vindo ao GTEM, {$user->name}! Sua conta foi configurada com sucesso.");
    }
}
