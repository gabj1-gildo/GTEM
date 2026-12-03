<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SendTwoFactorCodeAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\TrustedDeviceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(
        LoginRequest $request,
        SendTwoFactorCodeAction $sendTwoFactorCodeAction,
        TrustedDeviceService $trustedDeviceService,
    ): RedirectResponse {
        $user = $request->validateCredentials();

        if ($trustedDeviceService->shouldChallenge($user, $request)) {
            $request->session()->put('login.2fa.user_id', $user->id);
            $request->session()->put('login.2fa.remember', $request->boolean('remember'));
            $sendTwoFactorCodeAction->execute($user, $request->ip() ?? '127.0.0.1');

            return redirect()->route('two-factor.challenge');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $trustedDeviceService->logBypassIfApplicable($user, $request);

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $sessionId = $request->hasSession() ? $request->session()->getId() : null;

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        if (
            $sessionId
            && !in_array(config('session.driver'), ['database', 'array'], true)
            && \Illuminate\Support\Facades\Schema::hasTable('sessions')
        ) {
            \Illuminate\Support\Facades\DB::table('sessions')->where('id', $sessionId)->delete();
        }

        return redirect('/');
    }
}
