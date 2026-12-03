<?php

use App\Models\ControleOleo;
use App\Models\OrdemManutencao;
use App\Models\User;
use App\Models\Veiculo;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->veiculo = Veiculo::create([
        'placa' => 'MAN1234',
        'modelo' => 'VOLKSBUS 15.190',
        'marca' => 'VOLKSWAGEN',
        'ano_fabricacao' => 2022,
        'tipo' => 'ONIBUS',
        'capacidade_passageiros' => 44,
        'frota' => 'PROPRIA',
        'km_atual' => 50000,
        'status' => 'OPERACIONAL',
    ]);
});

test('pode listar ordens de manutencao com autenticacao', function () {
    $response = $this->actingAs($this->user)->get(route('manutencoes.index'));
    $response->assertStatus(200);
});

test('pode cadastrar uma nova ordem de servico e atualizar km do veiculo', function () {
    $payload = [
        'veiculo_id' => $this->veiculo->id,
        'numero_ordem' => 'OS-2026-999',
        'data_servico' => '2026-03-15',
        'tipo_manutencao' => 'CORRETIVA',
        'oficina_fornecedor' => 'MECANICA CENTRAL',
        'km_momento' => 52000,
        'servico_executado' => 'Troca de lonas de freio dianteiras e tambor',
        'valor_total' => 1250.50,
        'observacoes' => 'Peças originais instaladas',
    ];

    $response = $this->actingAs($this->user)->post(route('manutencoes.store'), $payload);

    $response->assertRedirect(route('manutencoes.index'));

    $this->assertDatabaseHas('ordens_manutencao', [
        'numero_ordem' => 'OS-2026-999',
        'servico_executado' => 'TROCA DE LONAS DE FREIO DIANTEIRAS E TAMBOR',
        'valor_total' => 1250.50,
    ]);

    // O hodômetro do veículo deve ter subido de 50.000 para 52.000
    $this->veiculo->refresh();
    expect($this->veiculo->km_atual)->toBe(52000);
});

test('pode registrar troca de oleo e recalcular limite de +10000 km', function () {
    $payload = [
        'veiculo_id' => $this->veiculo->id,
        'data_troca' => '2026-03-20',
        'km_atual' => 53000,
        'oficina_fornecedor' => 'POSTO ESTRELA',
        'filtro_oleo_trocado' => true,
        'filtro_ar_trocado' => true,
        'filtro_combustivel_trocado' => false,
        'oleo_cambio_trocado' => false,
        'valor_total' => 600.00,
    ];

    $response = $this->actingAs($this->user)->post(route('manutencoes.troca-oleo'), $payload);

    $response->assertRedirect(route('manutencoes.index'));

    // Verifica se atualizou o controle de óleo com +10.000 KM
    $controle = ControleOleo::where('veiculo_id', $this->veiculo->id)->first();
    expect($controle)->not->toBeNull();
    expect($controle->km_proxima_troca)->toBe(63000);

    // Também deve ter criado uma ordem de manutenção preventiva
    $this->assertDatabaseHas('ordens_manutencao', [
        'veiculo_id' => $this->veiculo->id,
        'tipo_manutencao' => 'PREVENTIVA',
        'km_momento' => 53000,
    ]);
});

test('pode excluir ordem de manutencao', function () {
    $ordem = OrdemManutencao::create([
        'veiculo_id' => $this->veiculo->id,
        'numero_ordem' => 'OS-DEL-001',
        'data_servico' => '2026-03-10',
        'tipo_manutencao' => 'PREVENTIVA',
        'fase' => 'FINALIZADA',
        'oficina_fornecedor' => 'OFICINA X',
        'servico_executado' => 'Alinhamento e balanceamento',
        'valor_total' => 200.00,
    ]);

    $response = $this->actingAs($this->user)->delete(route('manutencoes.destroy', $ordem->id));

    $response->assertRedirect(route('manutencoes.index'));
    $this->assertSoftDeleted('ordens_manutencao', ['id' => $ordem->id]);
});
