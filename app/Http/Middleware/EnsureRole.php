<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Restringe acesso às rotas conforme os perfis (roles) autorizados e status ativo.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user && !$user->ativo) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Sua conta foi inativada pela Coordenação da SEMED. O acesso ao sistema está suspenso.',
            ]);
        }

        if (!$user || !in_array($user->role, $roles, true)) {
            if ($request->header('X-Inertia')) {
                return redirect()->route('dashboard')->with(
                    'error',
                    'Acesso negado: Seu perfil não possui permissão para realizar esta ação ou acessar este módulo.'
                );
            }

            abort(403, 'Acesso restrito ao perfil autorizado.');
        }

        return $next($request);
    }
}


