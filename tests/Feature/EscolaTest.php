<?php

use App\Actions\Rematricula\MatchTransportRoutesAction;
use App\Models\BairroComunidade;
use App\Models\Escola;
use App\Models\Linha;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('pode listar escolas no painel administrativo', function () {
    $response = $this->actingAs($this->user)->get(route('escolas.index'));
    $response->assertStatus(200);
});

test('pode cadastrar nova escola com turnos e series especificas', function () {
    $response = $this->actingAs($this->user)->post(route('escolas.store'), [
        'nome' => 'Escola Municipal Teste Pirapora',
        'codigo_inep' => '31999999',
        'rede' => 'MUNICIPAL',
        'telefone' => '(38) 3749-9999',
        'endereco' => 'Rua Teste, 100, Centro',
        'turnos_disponiveis' => ['MANHA', 'TARDE'],
        'series_disponiveis' => ['6º Ano', '7º Ano', '8º Ano', '9º Ano'],
        'status' => 'ATIVA',
    ]);

    $response->assertRedirect(route('escolas.index'));
    $this->assertDatabaseHas('escolas', [
        'nome' => 'Escola Municipal Teste Pirapora',
        'codigo_inep' => '31999999',
        'rede' => 'MUNICIPAL',
    ]);

    $escola = Escola::where('codigo_inep', '31999999')->first();
    expect($escola->series_disponiveis)->toContain('9º Ano');
    expect($escola->turnos_disponiveis)->toContain('MANHA');
});

test('valida duplicidade de inep ao atualizar escola', function () {
    $escola1 = Escola::create([
        'nome' => 'Escola 1',
        'codigo_inep' => '31111111',
        'rede' => 'MUNICIPAL',
        'status' => 'ATIVA',
    ]);

    $escola2 = Escola::create([
        'nome' => 'Escola 2',
        'codigo_inep' => '31222222',
        'rede' => 'MUNICIPAL',
        'status' => 'ATIVA',
    ]);

    $response = $this->actingAs($this->user)->put(route('escolas.update', $escola2->id), [
        'nome' => 'Escola 2 Alterada',
        'codigo_inep' => '31111111', // repetido da escola 1
        'rede' => 'MUNICIPAL',
        'turnos_disponiveis' => ['MANHA'],
        'status' => 'ATIVA',
    ]);

    $response->assertSessionHasErrors('codigo_inep');
});

test('motor de cruzamento de rotas cruza bairro, turno e escola corretamente', function () {
    $bairro = BairroComunidade::firstOrCreate(
        ['nome' => 'BAIRRO TESTE ZONA'],
        ['zona' => 'RURAL']
    );

    $escola = Escola::firstOrCreate(
        ['nome' => 'Escola Teste Rota'],
        ['rede' => 'MUNICIPAL', 'status' => 'ATIVA']
    );

    $linhaMatutino = Linha::create([
        'nome' => 'ROTA TESTE MANHA',
        'tipo_itinerario' => 'RURAL',
    ]);

    $linhaVespertino = Linha::create([
        'nome' => 'ROTA TESTE TARDE',
        'tipo_itinerario' => 'RURAL',
    ]);

    // Vincula bairros com turno específico
    $linhaMatutino->bairros()->attach($bairro->id, ['turno' => 'MANHA']);
    $linhaVespertino->bairros()->attach($bairro->id, ['turno' => 'TARDE']);

    // Vincula escola
    $linhaMatutino->escolas()->attach($escola->id);
    $linhaVespertino->escolas()->attach($escola->id);

    $action = app(MatchTransportRoutesAction::class);

    // Consulta para o turno da MANHA
    $rotasManha = $action->execute('BAIRRO TESTE ZONA', $escola->id, 'MANHA');
    expect($rotasManha->pluck('id'))->toContain($linhaMatutino->id);
    expect($rotasManha->pluck('id'))->not->toContain($linhaVespertino->id);

    // Consulta para o turno da TARDE
    $rotasTarde = $action->execute('BAIRRO TESTE ZONA', $escola->id, 'TARDE');
    expect($rotasTarde->pluck('id'))->toContain($linhaVespertino->id);
    expect($rotasTarde->pluck('id'))->not->toContain($linhaMatutino->id);
});
