<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    /**
     * Garante que operadores inativados tenham o acesso cortado imediatamente,
     * mesmo que possuam sessão aberta ou cookie de "lembrar-me".
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->ativo) {
            Auth::guard('web')->logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Esta conta de operador foi inativada pela Coordenação da SEMED. O acesso foi encerrado.',
            ]);
        }

        // Espelha presença na tabela sessions caso o ambiente utilize driver baseado em arquivo/cookie
        if (
            $user
            && $request->hasSession()
            && !in_array(config('session.driver'), ['database', 'array'], true)
            && \Illuminate\Support\Facades\Schema::hasTable('sessions')
        ) {
            $sessionId = $request->session()->getId();
            if (!empty($sessionId)) {
                \Illuminate\Support\Facades\DB::table('sessions')->updateOrInsert(
                    ['id' => $sessionId],
                    [
                        'user_id' => $user->id,
                        'ip_address' => $request->ip(),
                        'user_agent' => substr((string) $request->userAgent(), 0, 500),
                        'payload' => '',
                        'last_activity' => now()->getTimestamp(),
                    ]
                );
            }
        }

        return $next($request);
    }
}

