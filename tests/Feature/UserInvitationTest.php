<?php

use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'role' => 'admin',
        'ativo' => true,
    ]);

    $this->comum = User::factory()->create([
        'role' => 'atendente',
        'ativo' => true,
    ]);
});

test('rota publica de registro livre esta desativada e redireciona para login', function () {
    $response = $this->get(route('register'));
    $response->assertRedirect(route('login'));

    $postResponse = $this->post(route('register'), [
        'name' => 'Tentativa Invasao',
        'email' => 'hacker@teste.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);
    $postResponse->assertRedirect(route('login'));
});

test('admin pode gerar convite de acesso para novo operador', function () {
    $response = $this->actingAs($this->admin)->post(route('usuarios.convites.store'), [
        'email' => 'novo.atendente@educacao.pirapora.mg.gov.br',
        'name' => 'Carlos Convidado',
        'role' => 'atendente',
        'dias_validade' => 7,
    ]);

    $response->assertSessionHas('success');
    $this->assertDatabaseHas('user_invitations', [
        'email' => 'novo.atendente@educacao.pirapora.mg.gov.br',
        'role' => 'atendente',
        'invited_by' => $this->admin->id,
    ]);
});

test('usuario nao admin nao pode gerar convites', function () {
    $response = $this->actingAs($this->comum)->post(route('usuarios.convites.store'), [
        'email' => 'tentativa@teste.com',
        'role' => 'atendente',
    ]);

    $response->assertStatus(403);
});

test('convidado pode acessar a tela de definicao de senha pelo token', function () {
    $invitation = UserInvitation::create([
        'email' => 'maria.operadora@pirapora.mg.gov.br',
        'name' => 'Maria Operadora',
        'role' => 'gestor_frota',
        'token' => 'token_seguro_teste_1234567890',
        'invited_by' => $this->admin->id,
        'expires_at' => now()->addDays(7),
    ]);

    $response = $this->get(route('convite.accept', $invitation->token));
    $response->assertStatus(200);
});

test('convidado pode aceitar convite, definir senha e logar no sistema', function () {
    $invitation = UserInvitation::create([
        'email' => 'jose.monitor@pirapora.mg.gov.br',
        'name' => 'José Monitor',
        'role' => 'monitor',
        'token' => 'token_valido_jose_987654321',
        'invited_by' => $this->admin->id,
        'expires_at' => now()->addDays(5),
    ]);

    $response = $this->post(route('convite.store', $invitation->token), [
        'name' => 'José da Silva Monitor',
        'cpf' => '123.456.789-00',
        'telefone' => '(38) 98888-7777',
        'password' => 'NovaSenhaSegura@2026',
        'password_confirmation' => 'NovaSenhaSegura@2026',
    ]);

    $response->assertRedirect(route('dashboard'));

    // Verifica que o usuário foi criado no banco com os dados corretos
    $this->assertDatabaseHas('users', [
        'email' => 'jose.monitor@pirapora.mg.gov.br',
        'name' => 'José da Silva Monitor',
        'role' => 'monitor',
        'cpf' => '12345678900',
        'ativo' => true,
    ]);

    // Verifica que o convite foi marcado como aceito
    $invitation->refresh();
    expect($invitation->isAccepted())->toBeTrue();

    // Verifica que o usuário está autenticado
    $this->assertAuthenticated();
});

test('rejeita tentativa de aceitar convite expirado', function () {
    $invitation = UserInvitation::create([
        'email' => 'expirado@pirapora.mg.gov.br',
        'role' => 'atendente',
        'token' => 'token_expirado_000000',
        'invited_by' => $this->admin->id,
        'expires_at' => now()->subDay(),
    ]);

    $response = $this->get(route('convite.accept', $invitation->token));
    $response->assertRedirect(route('login'));
    $response->assertSessionHas('error');
});

test('admin pode revogar convite pendente', function () {
    $invitation = UserInvitation::create([
        'email' => 'revogar@pirapora.mg.gov.br',
        'role' => 'atendente',
        'token' => 'token_revogacao_111111',
        'invited_by' => $this->admin->id,
        'expires_at' => now()->addDays(3),
    ]);

    $response = $this->actingAs($this->admin)->delete(route('usuarios.convites.destroy', $invitation->id));
    $response->assertSessionHas('success');

    $this->assertDatabaseMissing('user_invitations', [
        'id' => $invitation->id,
    ]);
});
