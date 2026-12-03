<?php

use App\Actions\User\ToggleUserStatusAction;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create([
        'role' => 'admin',
        'ativo' => true,
    ]);
});

test('pode listar usuarios e estatisticas de perfis', function () {
    $response = $this->actingAs($this->user)->get(route('usuarios.index'));

    $response->assertStatus(200);
});

test('pode cadastrar novo operador com papel e validacoes', function () {
    $payload = [
        'name' => 'Maria Auxiliadora Silva',
        'email' => 'maria.auxiliadora@semed.pirapora.mg.gov.br',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
        'role' => 'atendente',
        'ativo' => true,
        'cpf' => '123.456.789-00',
        'telefone' => '(38) 99999-1111',
    ];

    $response = $this->actingAs($this->user)->post(route('usuarios.store'), $payload);

    $response->assertRedirect(route('usuarios.index'));
    $this->assertDatabaseHas('users', [
        'name' => 'Maria Auxiliadora Silva',
        'email' => 'maria.auxiliadora@semed.pirapora.mg.gov.br',
        'role' => 'atendente',
    ]);
});

test('pode atualizar dados de um operador', function () {
    $operador = User::create([
        'name' => 'Operador Teste',
        'email' => 'operador.teste@pirapora.mg.gov.br',
        'password' => bcrypt('password123'),
        'role' => 'monitor',
        'ativo' => true,
    ]);

    $payload = [
        'name' => 'Operador Atualizado',
        'email' => 'operador.atualizado@pirapora.mg.gov.br',
        'role' => 'gestor_frota',
        'ativo' => true,
    ];

    $response = $this->actingAs($this->user)->put(route('usuarios.update', $operador->id), $payload);

    $response->assertRedirect(route('usuarios.index'));
    $this->assertDatabaseHas('users', [
        'id' => $operador->id,
        'name' => 'Operador Atualizado',
        'role' => 'gestor_frota',
    ]);
});

test('pode alternar status ativo e inativo de um operador via toggle-status', function () {
    $operador = User::create([
        'name' => 'Operador Desativavel',
        'email' => 'desativavel@pirapora.mg.gov.br',
        'password' => bcrypt('password123'),
        'role' => 'atendente',
        'ativo' => true,
    ]);

    // Inativar conta
    $responseInativar = $this->actingAs($this->user)->patch(route('usuarios.toggle-status', $operador->id));

    $responseInativar->assertRedirect(route('usuarios.index'));
    $responseInativar->assertSessionHas('success');
    expect($operador->fresh()->ativo)->toBeFalse();
    $this->assertDatabaseHas('audit_logs', [
        'module' => 'usuarios',
        'action' => 'inativar_conta',
        'record_id' => $operador->id,
    ]);

    // Reativar conta
    $responseReativar = $this->actingAs($this->user)->patch(route('usuarios.toggle-status', $operador->id));

    $responseReativar->assertRedirect(route('usuarios.index'));
    $responseReativar->assertSessionHas('success');
    expect($operador->fresh()->ativo)->toBeTrue();
    $this->assertDatabaseHas('audit_logs', [
        'module' => 'usuarios',
        'action' => 'reativar_conta',
        'record_id' => $operador->id,
    ]);
});

test('impede auto-inativacao do proprio administrador autenticado (RN11)', function () {
    $response = $this->actingAs($this->user)->patch(route('usuarios.toggle-status', $this->user->id));

    $response->assertRedirect(route('usuarios.index'));
    $response->assertSessionHas('error');
    expect($this->user->fresh()->ativo)->toBeTrue();
});

test('impede desativacao do ultimo administrador geral ativo do sistema (RN11)', function () {
    $atendente = User::factory()->create([
        'role' => 'atendente',
        'ativo' => true,
    ]);

    $this->actingAs($atendente);
    $resultado = app(ToggleUserStatusAction::class)->execute($this->user);

    expect($resultado['ok'])->toBeFalse();
    expect($resultado['message'])->toContain('único Administrador Geral ativo');
    expect($this->user->fresh()->ativo)->toBeTrue();
});

test('usuario nao-admin nao pode acessar gerenciamento de usuarios', function () {
    $atendente = User::factory()->create([
        'role' => 'atendente',
        'ativo' => true,
    ]);

    $response = $this->actingAs($atendente)->get(route('usuarios.index'));

    $response->assertStatus(403);
});

test('usuario nao-admin nao pode cadastrar operador', function () {
    $monitor = User::factory()->create([
        'role' => 'monitor',
        'ativo' => true,
    ]);

    $payload = [
        'name' => 'Tentativa Invalida',
        'email' => 'tentativa@semed.pirapora.mg.gov.br',
        'password' => 'secret1234',
        'password_confirmation' => 'secret1234',
        'role' => 'atendente',
        'ativo' => true,
    ];

    $response = $this->actingAs($monitor)->post(route('usuarios.store'), $payload);

    $response->assertStatus(403);
});

test('exibe operador autenticado e demais sessoes ativas como online e permite desconexao remota', function () {
    $outroOperador = User::factory()->create([
        'name' => 'Operador Online',
        'role' => 'atendente',
        'ativo' => true,
    ]);

    \Illuminate\Support\Facades\DB::table('sessions')->insert([
        'id' => 'sessao-ativa-teste-001',
        'user_id' => $outroOperador->id,
        'ip_address' => '10.0.0.25',
        'user_agent' => 'Mozilla/5.0',
        'payload' => '',
        'last_activity' => now()->getTimestamp(),
    ]);

    $response = $this->actingAs($this->user)->get(route('usuarios.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->component('Users/Index')
        ->where('stats.online', 2)
        ->where('users.data', function ($rows) use ($outroOperador) {
            $collection = collect($rows);
            $selfRow = $collection->firstWhere('id', $this->user->id);
            $otherRow = $collection->firstWhere('id', $outroOperador->id);

            return $selfRow
                && $selfRow['is_online'] === true
                && $otherRow
                && $otherRow['is_online'] === true
                && $otherRow['ip_address'] === '10.0.0.25'
                && $otherRow['active_sessions_count'] === 1;
        })
    );

    $disconnect = $this->actingAs($this->user)->post(route('usuarios.encerrar-sessao', $outroOperador->id));
    $disconnect->assertRedirect(route('usuarios.index'));
    $disconnect->assertSessionHas('success');

    $this->assertDatabaseMissing('sessions', [
        'id' => 'sessao-ativa-teste-001',
    ]);
});
