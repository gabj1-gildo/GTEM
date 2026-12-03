<?php

use App\Models\Escala;
use App\Models\Linha;
use App\Models\Monitor;
use App\Models\Motorista;
use App\Models\User;
use App\Models\Veiculo;
use Carbon\Carbon;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->motorista = Motorista::create([
        'nome' => 'CARLOS ALBERTO SILVA',
        'cpf' => '11122233344',
        'numero_cnh' => '09876543210',
        'categoria_cnh' => 'D',
        'validade_cnh' => Carbon::today()->addMonths(6),
        'validade_curso_transporte_escolar' => Carbon::today()->addYears(2),
        'status' => 'ATIVO',
    ]);

    $this->veiculo = Veiculo::create([
        'placa' => 'MOT0001',
        'modelo' => 'VOLKSBUS 15.190',
        'marca' => 'VOLKSWAGEN',
        'ano_fabricacao' => 2022,
        'tipo' => 'ONIBUS',
        'capacidade_passageiros' => 44,
        'frota' => 'PROPRIA',
        'km_atual' => 40000,
        'status' => 'OPERACIONAL',
    ]);

    $this->linha = Linha::create([
        'codigo_linha' => 'L-TEST-01',
        'nome' => 'ROTA RURAL BURITIS',
        'tipo' => 'RURAL',
        'turno' => 'MANHA',
        'capacidade_total' => 44,
        'status' => 'ATIVA',
    ]);
});

test('pode listar motoristas com autenticacao e radar CNH', function () {
    $response = $this->actingAs($this->user)->get(route('motoristas.index'));
    $response->assertStatus(200);
});

test('pode cadastrar novo motorista com categoria D e CNH valida', function () {
    $payload = [
        'nome' => 'José da Silva Santos',
        'cpf' => '555.666.777-88',
        'numero_cnh' => '12345678901',
        'categoria_cnh' => 'D',
        'validade_cnh' => Carbon::today()->addYears(1)->format('Y-m-d'),
        'validade_curso_transporte_escolar' => Carbon::today()->addYears(3)->format('Y-m-d'),
        'telefone' => '(38) 98888-7777',
        'status' => 'ATIVO',
    ];

    $response = $this->actingAs($this->user)->post(route('motoristas.store'), $payload);

    $response->assertRedirect(route('motoristas.index'));
    $this->assertDatabaseHas('motoristas', [
        'nome' => 'JOSÉ DA SILVA SANTOS',
        'cpf' => '55566677788',
        'categoria_cnh' => 'D',
    ]);
});

test('rejeita categoria de CNH incompativel com transporte escolar', function () {
    $payload = [
        'nome' => 'Invalido Silva',
        'cpf' => '999.888.777-66',
        'numero_cnh' => '99999999999',
        'categoria_cnh' => 'B', // Apenas D, AD, AE são permitidas
        'validade_cnh' => Carbon::today()->addYears(1)->format('Y-m-d'),
        'status' => 'ATIVO',
    ];

    $response = $this->actingAs($this->user)->post(route('motoristas.store'), $payload);

    $response->assertSessionHasErrors('categoria_cnh');
});

test('pode cadastrar monitor de transporte escolar', function () {
    $payload = [
        'nome' => 'Ana Paula Ferreira',
        'cpf' => '333.444.555-66',
        'matricula_funcional' => 'MON-001',
        'telefone' => '(38) 99111-2222',
        'status' => 'ATIVO',
    ];

    $response = $this->actingAs($this->user)->post(route('monitores.store'), $payload);

    $response->assertRedirect(route('motoristas.index'));
    $this->assertDatabaseHas('monitores', [
        'nome' => 'ANA PAULA FERREIRA',
        'matricula_funcional' => 'MON-001',
    ]);
});

test('pode alocar escala de trabalho para linha e turno (RN-10)', function () {
    $payload = [
        'data' => Carbon::tomorrow()->format('Y-m-d'),
        'linha_id' => $this->linha->id,
        'veiculo_id' => $this->veiculo->id,
        'motorista_id' => $this->motorista->id,
        'turno' => 'MANHA',
        'tipo_dia' => 'DIA_UTIL',
    ];

    $response = $this->actingAs($this->user)->post(route('escalas.store'), $payload);

    $response->assertRedirect(route('motoristas.index'));
    $this->assertDatabaseHas('escalas', [
        'linha_id' => $this->linha->id,
        'veiculo_id' => $this->veiculo->id,
        'motorista_id' => $this->motorista->id,
        'turno' => 'MANHA',
    ]);
});

test('bloqueia alocacao de escala se motorista estiver com CNH vencida (RN-05)', function () {
    $motoristaVencido = Motorista::create([
        'nome' => 'MOTORISTA COM CNH VENCIDA',
        'cpf' => '99911122233',
        'numero_cnh' => '11111111111',
        'categoria_cnh' => 'D',
        'validade_cnh' => Carbon::yesterday(),
        'status' => 'ATIVO',
    ]);

    $payload = [
        'data' => Carbon::today()->format('Y-m-d'),
        'linha_id' => $this->linha->id,
        'veiculo_id' => $this->veiculo->id,
        'motorista_id' => $motoristaVencido->id,
        'turno' => 'MANHA',
        'tipo_dia' => 'DIA_UTIL',
    ];

    $response = $this->actingAs($this->user)->post(route('escalas.store'), $payload);

    $response->assertSessionHasErrors('motorista_id');
});

test('bloqueia conflito de mesmo motorista escalado em duas linhas no mesmo dia e turno (RN-10)', function () {
    $outraLinha = Linha::create([
        'codigo_linha' => 'L-TEST-02',
        'nome' => 'ROTA RURAL TAPERA',
        'tipo' => 'RURAL',
        'turno' => 'MANHA',
        'capacidade_total' => 30,
        'status' => 'ATIVA',
    ]);

    $data = Carbon::tomorrow()->format('Y-m-d');

    // Primeira alocação na linha 1
    Escala::create([
        'data' => $data,
        'linha_id' => $this->linha->id,
        'veiculo_id' => $this->veiculo->id,
        'motorista_id' => $this->motorista->id,
        'turno' => 'MANHA',
        'tipo_dia' => 'DIA_UTIL',
    ]);

    // Tentativa de alocar o mesmo motorista na outra linha no mesmo dia e turno
    $outroVeiculo = Veiculo::create([
        'placa' => 'MOT0002',
        'modelo' => 'MICROONIBUS',
        'marca' => 'VOLKSWAGEN',
        'ano_fabricacao' => 2021,
        'tipo' => 'MICROONIBUS',
        'capacidade_passageiros' => 25,
        'frota' => 'PROPRIA',
        'km_atual' => 20000,
        'status' => 'OPERACIONAL',
    ]);

    $payload = [
        'data' => $data,
        'linha_id' => $outraLinha->id,
        'veiculo_id' => $outroVeiculo->id,
        'motorista_id' => $this->motorista->id,
        'turno' => 'MANHA',
        'tipo_dia' => 'DIA_UTIL',
    ];

    $response = $this->actingAs($this->user)->post(route('escalas.store'), $payload);

    $response->assertSessionHasErrors('motorista_id');
});
