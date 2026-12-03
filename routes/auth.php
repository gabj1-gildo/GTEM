<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', function () {
        return redirect()->route('login')->with('info', 'O auto-cadastro público está desativado. O acesso ao GTEM é concedido exclusivamente via convite oficial ou cadastro prévio pela administração municipal.');
    })->name('register');

    Route::post('register', function () {
        return redirect()->route('login')->with('error', 'O auto-cadastro público está desativado.');
    });

    Route::get('convite/{token}', [\App\Http\Controllers\UserInvitationController::class, 'showAcceptForm'])
        ->name('convite.accept');

    Route::post('convite/{token}', [\App\Http\Controllers\UserInvitationController::class, 'accept'])
        ->name('convite.store');


    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('dois-fatores', [\App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController::class, 'create'])
        ->name('two-factor.challenge');

    Route::post('dois-fatores', [\App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController::class, 'store'])
        ->name('two-factor.store');

    Route::post('dois-fatores/reenviar', [\App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController::class, 'resend'])
        ->name('two-factor.resend');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
