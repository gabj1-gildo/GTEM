<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SendTwoFactorCodeAction;
use App\Actions\Auth\VerifyTwoFactorCodeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorChallengeRequest;
use App\Models\User;
use App\Services\TrustedDeviceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorAuthenticatedSessionController extends Controller
{
    /**
     * Exibe o formulário de validação de dois fatores (2FA).
     */
    public function create(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has('login.2fa.user_id')) {
            return redirect()->route('login');
        }

        $user = User::find($request->session()->get('login.2fa.user_id'));
        if (! $user) {
            return redirect()->route('login');
        }

        $parts = explode('@', $user->email);
        $namePart = $parts[0] ?? '';
        $maskedName = strlen($namePart) > 2
            ? substr($namePart, 0, 2) . str_repeat('*', max(1, strlen($namePart) - 3)) . substr($namePart, -1)
            : $namePart . '***';

        return Inertia::render('Auth/TwoFactorChallenge', [
            'email_masked' => $maskedName . '@' . ($parts[1] ?? 'pirapora.mg.gov.br'),
            'user_name' => $user->name,
            'trusted_device_days' => (int) config('gtem.two_factor_trusted_device_days', 30),
            'status' => session('status'),
        ]);
    }

    /**
     * Valida o código digitado e estabelece a sessão autenticada.
     */
    public function store(
        TwoFactorChallengeRequest $request,
        VerifyTwoFactorCodeAction $verifyAction,
        TrustedDeviceService $trustedDeviceService,
    ): RedirectResponse {
        if (! $request->session()->has('login.2fa.user_id')) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($request->session()->get('login.2fa.user_id'));
        $verifyAction->execute($user, (string) $request->validated('code'), $request->ip() ?? '127.0.0.1');

        $remember = $request->session()->pull('login.2fa.remember', false);
        $request->session()->forget('login.2fa.user_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $response = redirect()->intended(route('dashboard', absolute: false));

        if ($request->boolean('trust_device') && (int) config('gtem.two_factor_trusted_device_days', 30) > 0) {
            $trustedDeviceService->logTrustedDeviceIssued($user);
            $response->withCookie($trustedDeviceService->makeCookie($user));
        }

        return $response;
    }

    /**
     * Reenvia um novo código OTP para o e-mail do operador com cooldown de 60 segundos.
     */
    public function resend(Request $request, SendTwoFactorCodeAction $sendAction): RedirectResponse
    {
        if (! $request->session()->has('login.2fa.user_id')) {
            return redirect()->route('login');
        }

        $userId = $request->session()->get('login.2fa.user_id');
        $throttleKey = '2fa-resend:' . $userId;

        if (RateLimiter::tooManyAttempts($throttleKey, 1)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'code' => "Aguarde {$seconds} segundos antes de solicitar um novo código.",
            ]);
        }

        $user = User::findOrFail($userId);
        $sendAction->execute($user, $request->ip() ?? '127.0.0.1');
        RateLimiter::hit($throttleKey, 60);

        return back()->with('status', 'Um novo código de verificação foi enviado para o seu e-mail.');
    }
}

