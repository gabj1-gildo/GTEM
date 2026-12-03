<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    /**
     * Handle an incoming request.
     *
     * Permite o acesso somente a usuários ativos de Nível 1 (Administrador / Coordenador Geral).
     */
    public function handle(Request $request, Closure $next): Response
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

        if (!$user || $user->role !== 'admin') {
            if ($request->header('X-Inertia')) {
                return back()->with('error', 'Acesso negado: Somente administradores (Nível 1) têm permissão para acessar a gestão de usuários e auditoria.');
            }

            abort(403, 'Acesso restrito: Somente administradores (Nível 1) podem acessar este recurso.');
        }

        return $next($request);
    }
}
