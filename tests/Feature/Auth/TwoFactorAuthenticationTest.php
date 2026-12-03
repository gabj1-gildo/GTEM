<?php

use App\Mail\TwoFactorCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('dispara codigo otp de 6 digitos por email no login e registra auditoria 2fa_code_dispatched', function () {
    Mail::fake();

    $user = User::factory()->create([
        'two_factor_enabled' => true,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.challenge', absolute: false));
    $this->assertGuest();

    $user->refresh();
    expect($user->two_factor_code)->not->toBeNull();
    expect($user->two_factor_code)->toMatch('/^\d{6}$/');
    expect($user->two_factor_expires_at)->not->toBeNull();
    expect($user->two_factor_attempts)->toBe(0);

    Mail::assertSent(TwoFactorCodeMail::class, function (TwoFactorCodeMail $mail) use ($user) {
        return $mail->hasTo($user->email) && $mail->code === $user->two_factor_code;
    });

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'Autenticação',
        'action' => '2fa_code_dispatched',
        'record_id' => $user->id,
    ]);
});

test('confirma codigo 2fa valido, autentica sessao e registra auditoria 2fa_login_success', function () {
    Mail::fake();

    $user = User::factory()->create([
        'two_factor_enabled' => true,
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $codigoGerado = $user->fresh()->two_factor_code;

    // Pode renderizar a tela de desafio antes de submeter
    $challengeScreen = $this->get(route('two-factor.challenge'));
    $challengeScreen->assertStatus(200);

    $response = $this->post(route('two-factor.store'), [
        'code' => $codigoGerado,
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));

    $user->refresh();
    expect($user->two_factor_code)->toBeNull();
    expect($user->two_factor_expires_at)->toBeNull();
    expect($user->two_factor_attempts)->toBe(0);

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'Autenticação',
        'action' => '2fa_login_success',
        'record_id' => $user->id,
    ]);
});

test('rejeita codigo 2fa invalido incrementando tentativas e invalida apos 5 falhas', function () {
    $user = User::factory()->create([
        'two_factor_enabled' => true,
        'two_factor_code' => '654321',
        'two_factor_expires_at' => now()->addMinutes(10),
        'two_factor_attempts' => 0,
    ]);

    // 5 tentativas incorretas incrementando two_factor_attempts de 1 até 5
    for ($tentativa = 1; $tentativa <= 5; $tentativa++) {
        $response = $this->withSession(['login.2fa.user_id' => $user->id])
            ->post(route('two-factor.store'), [
                'code' => '000000',
            ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
        expect($user->fresh()->two_factor_attempts)->toBe($tentativa);
    }

    // Na 6ª tentativa (mesmo informando o código original), o bloqueio de 5 falhas invalida o código
    $sextaTentativa = $this->withSession(['login.2fa.user_id' => $user->id])
        ->post(route('two-factor.store'), [
            'code' => '654321',
        ]);

    $sextaTentativa->assertSessionHasErrors('code');
    $this->assertGuest();

    $user->refresh();
    expect($user->two_factor_code)->toBeNull();
    expect($user->two_factor_expires_at)->toBeNull();
    expect($user->two_factor_attempts)->toBe(0);
});

test('rejeita codigo 2fa expirado apos 10 minutos e limpa o codigo pendente', function () {
    $user = User::factory()->create([
        'two_factor_enabled' => true,
        'two_factor_code' => '123456',
        'two_factor_expires_at' => now()->subMinute(),
        'two_factor_attempts' => 0,
    ]);

    $response = $this->withSession(['login.2fa.user_id' => $user->id])
        ->post(route('two-factor.store'), [
            'code' => '123456',
        ]);

    $response->assertSessionHasErrors('code');
    $this->assertGuest();

    $user->refresh();
    expect($user->two_factor_code)->toBeNull();
    expect($user->two_factor_expires_at)->toBeNull();
});

test('papel fora de GTEM_2FA_REQUIRED_ROLES autentica diretamente sem desafio OTP', function () {
    Mail::fake();
    config(['gtem.two_factor_required_roles' => ['admin', 'atendente']]);

    $monitor = User::factory()->create([
        'role' => 'monitor',
        'two_factor_enabled' => true,
    ]);

    $response = $this->post('/login', [
        'email' => $monitor->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($monitor);
    $response->assertRedirect(route('dashboard', absolute: false));
    Mail::assertNothingSent();

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'Autenticação',
        'action' => '2fa_role_policy_bypass',
        'record_id' => $monitor->id,
    ]);
});

test('marcar confiar neste dispositivo grava cookie criptografado e dispensa OTP no login seguinte', function () {
    Mail::fake();
    $cookieName = config('gtem.two_factor_trusted_cookie', 'gtem_trusted_device');

    $user = User::factory()->create([
        'role' => 'admin',
        'two_factor_enabled' => true,
    ]);

    // 1º login exige OTP
    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('two-factor.challenge', absolute: false));

    $otpCode = $user->fresh()->two_factor_code;

    // Conclui OTP marcando "Confiar neste dispositivo"
    $challengeResponse = $this->post(route('two-factor.store'), [
        'code' => $otpCode,
        'trust_device' => true,
    ]);

    $this->assertAuthenticatedAs($user);
    $challengeResponse->assertRedirect(route('dashboard', absolute: false));
    $challengeResponse->assertCookie($cookieName);

    $trustedCookie = $challengeResponse->getCookie($cookieName);
    expect($trustedCookie)->not->toBeNull();
    expect($trustedCookie->isHttpOnly())->toBeTrue();
    expect($trustedCookie->getSameSite())->toBe('lax');

    $tokenValue = $trustedCookie->getValue();

    // Faz logout e realiza novo login apresentando o cookie do dispositivo confiável
    $this->post('/logout');
    $this->assertGuest();

    Mail::fake();

    $secondLogin = $this->withCookie($cookieName, $tokenValue)->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $secondLogin->assertRedirect(route('dashboard', absolute: false));
    Mail::assertNothingSent();

    $this->assertDatabaseHas('audit_logs', [
        'module' => 'Autenticação',
        'action' => '2fa_trusted_device_bypass',
        'record_id' => $user->id,
    ]);
});

test('alterar a senha invalida automaticamente o dispositivo confiavel e volta a exigir OTP', function () {
    Mail::fake();
    $cookieName = config('gtem.two_factor_trusted_cookie', 'gtem_trusted_device');

    $user = User::factory()->create([
        'role' => 'atendente',
        'two_factor_enabled' => true,
    ]);

    // Emite cookie confiável via fluxo completo de OTP
    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $challengeResponse = $this->post(route('two-factor.store'), [
        'code' => $user->fresh()->two_factor_code,
        'trust_device' => true,
    ]);

    $tokenAntesDaTroca = $challengeResponse->getCookie($cookieName)->getValue();

    // Usuário altera a própria senha autenticada
    $this->put('/password', [
        'current_password' => 'password',
        'password' => 'NovaSenhaForte@2026',
        'password_confirmation' => 'NovaSenhaForte@2026',
    ])->assertSessionHasNoErrors();

    $this->post('/logout');
    $this->assertGuest();

    Mail::fake();

    // Tenta logar reutilizando o cookie antigo após troca da senha: deve exigir novo desafio OTP!
    $loginAposTroca = $this->withCookie($cookieName, $tokenAntesDaTroca)->post('/login', [
        'email' => $user->email,
        'password' => 'NovaSenhaForte@2026',
    ]);

    $this->assertGuest();
    $loginAposTroca->assertRedirect(route('two-factor.challenge', absolute: false));
    Mail::assertSent(TwoFactorCodeMail::class);
});
