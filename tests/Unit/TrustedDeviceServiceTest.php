<?php

use App\Models\User;
use App\Services\TrustedDeviceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class);

afterEach(function () {
    Carbon::setTestNow();
});

function makeInMemoryUser(int $id, string $plainPassword = 'password-inicial', string $role = 'atendente'): User
{
    $user = new User();
    $user->setRawAttributes([
        'id' => $id,
        'name' => "Operador {$id}",
        'email' => "operador{$id}@pirapora.mg.gov.br",
        'password' => Hash::make($plainPassword),
        'role' => $role,
        'two_factor_enabled' => 1,
    ], true);

    return $user;
}

test('gera token criptografado e valida com sucesso para o mesmo usuario dentro da validade', function () {
    $service = new TrustedDeviceService();
    $user = makeInMemoryUser(42);

    $token = $service->generateToken($user, 30);

    expect($token)->toBeString()->not->toBeEmpty();
    expect($service->validateToken($token, $user))->toBeTrue();
});

test('rejeita token de dispositivo confiavel quando apresentado para outro user_id', function () {
    $service = new TrustedDeviceService();
    $userOriginal = makeInMemoryUser(10, 'mesma-senha');
    $outroUsuario = makeInMemoryUser(99, 'mesma-senha');

    $token = $service->generateToken($userOriginal, 30);

    expect($service->validateToken($token, $outroUsuario))->toBeFalse();
});

test('rejeita token de dispositivo confiavel apos expiracao do prazo configurado', function () {
    Carbon::setTestNow(Carbon::create(2026, 5, 1, 12, 0, 0));

    $service = new TrustedDeviceService();
    $user = makeInMemoryUser(15);
    $token = $service->generateToken($user, 30);

    // Dentro de 29 dias continua válido
    Carbon::setTestNow(Carbon::create(2026, 5, 30, 12, 0, 0));
    expect($service->validateToken($token, $user))->toBeTrue();

    // Após 30 dias + 1 segundo expira
    Carbon::setTestNow(Carbon::create(2026, 5, 31, 12, 0, 1));
    expect($service->validateToken($token, $user))->toBeFalse();
});

test('invalida automaticamente todos os dispositivos confiaveis quando a senha do usuario e alterada', function () {
    $service = new TrustedDeviceService();
    $user = makeInMemoryUser(21, 'senha-antiga-123');

    $token = $service->generateToken($user, 30);
    expect($service->validateToken($token, $user))->toBeTrue();

    // Simula alteração de senha (novo hash bcrypt muda o pwd_fingerprint HMAC)
    $user->setRawAttributes(array_merge($user->getAttributes(), [
        'password' => Hash::make('senha-nova-456'),
    ]), true);

    expect($service->validateToken($token, $user))->toBeFalse();
});

test('rejeita payloads vazios ou adulterados e configura cookie HttpOnly com SameSite Lax', function () {
    $service = new TrustedDeviceService();
    $user = makeInMemoryUser(7);

    expect($service->validateToken(null, $user))->toBeFalse();
    expect($service->validateToken('', $user))->toBeFalse();
    expect($service->validateToken('ciphertext-invalido-adulterado', $user))->toBeFalse();

    $cookie = $service->makeCookie($user, 30);
    expect($cookie->getName())->toBe('gtem_trusted_device');
    expect($cookie->isHttpOnly())->toBeTrue();
    expect($cookie->getSameSite())->toBe('lax');
});
