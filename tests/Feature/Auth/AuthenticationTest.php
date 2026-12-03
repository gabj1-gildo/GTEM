<?php

use App\Mail\TwoFactorCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users with 2fa enabled are redirected to two-factor challenge and receive otp email', function () {
    Mail::fake();

    $user = User::factory()->create([
        'two_factor_enabled' => true,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertRedirect(route('two-factor.challenge', absolute: false));
    $response->assertSessionHas('login.2fa.user_id', $user->id);

    Mail::assertSent(TwoFactorCodeMail::class, function (TwoFactorCodeMail $mail) use ($user) {
        return $mail->hasTo($user->email) && strlen($mail->code) === 6;
    });
});

test('users with 2fa disabled can authenticate directly to dashboard', function () {
    $user = User::factory()->create([
        'two_factor_enabled' => false,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('inactive users cannot authenticate using the login screen', function () {
    $user = User::factory()->create([
        'ativo' => false,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('email');
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});
