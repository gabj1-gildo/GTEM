<?php

use App\Models\User;
use App\Models\Veiculo;

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('pode listar veiculos com autenticacao', function () {
    $response = $this->actingAs($this->user)->get(route('veiculos.index'));
    $response->assertStatus(200);
});

test('pode cadastrar um novo veiculo', function () {
    $response = $this->actingAs($this->user)->post(route('veiculos.store'), [
        'placa' => 'TST1234',
        'modelo' => 'OF 1519 TESTE',
        'marca' => 'MERCEDES-BENZ',
        'ano_fabricacao' => 2023,
        'tipo' => 'ONIBUS',
        'capacidade_passageiros' => 44,
        'capacidade_tanque' => 250,
        'frota' => 'PROPRIA',
        'km_inicial' => 15000,
        'km_atual' => 15000,
        'intervalo_km_troca_oleo' => 10000,
        'intervalo_meses_troca_oleo' => 6,
        'status' => 'OPERACIONAL',
    ]);

    $response->assertRedirect(route('veiculos.index'));
    $this->assertDatabaseHas('veiculos', [
        'placa' => 'TST1234',
        'km_inicial' => 15000,
        'intervalo_km_troca_oleo' => 10000,
    ]);
    $this->assertDatabaseHas('controles_oleo', ['km_proxima_troca' => 25000]);
    $this->assertDatabaseHas('audit_logs', ['module' => 'Veículos', 'action' => 'CRIOU']);
});

test('valida duplicidade de placa de veiculo', function () {
    Veiculo::create([
        'placa' => 'DUP9999',
        'modelo' => 'MICROONIBUS',
        'marca' => 'VOLKSWAGEN',
        'ano_fabricacao' => 2022,
        'tipo' => 'MICROONIBUS',
        'capacidade_passageiros' => 25,
        'capacidade_tanque' => 150,
        'frota' => 'PROPRIA',
        'km_atual' => 10000,
        'status' => 'OPERACIONAL',
    ]);

    $response = $this->actingAs($this->user)->post(route('veiculos.store'), [
        'placa' => 'DUP9999',
        'modelo' => 'NOVO MODELO',
        'marca' => 'VOLKSWAGEN',
        'ano_fabricacao' => 2022,
        'tipo' => 'MICROONIBUS',
        'capacidade_passageiros' => 25,
        'capacidade_tanque' => 150,
        'frota' => 'PROPRIA',
        'km_atual' => 10000,
        'status' => 'OPERACIONAL',
    ]);

    $response->assertSessionHasErrors('placa');
});
