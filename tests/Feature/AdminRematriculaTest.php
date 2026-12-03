<?php

use App\Models\Aluno;
use App\Models\Escola;
use App\Models\FilaEspera;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\Responsavel;
use App\Models\SolicitacaoRematricula;
use App\Models\SolicitacaoRematriculaItem;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->escola = Escola::create([
        'codigo_inep' => '31000001',
        'nome' => 'E.M. CORONEL RAMOS',
        'etapa_ensino' => 'FUNDAMENTAL',
        'polo_regiao' => 'URBANO',
        'status' => 'ATIVA',
    ]);

    $this->veiculo = \App\Models\Veiculo::create([
        'placa' => 'HOM001',
        'modelo' => 'OF 1519',
        'marca' => 'MERCEDES-BENZ',
        'ano_fabricacao' => 2022,
        'tipo' => 'ONIBUS',
        'capacidade_passageiros' => 40,
        'status' => 'OPERACIONAL',
    ]);

    $this->linha = Linha::create([
        'nome' => 'ROTA RURAL SAO FRANCISCO',
        'tipo_itinerario' => 'RURAL',
        'veiculo_id' => $this->veiculo->id,
    ]);

    $this->responsavel = Responsavel::create([
        'nome' => 'PATRICIA MENDES SILVA',
        'cpf' => '44455566677',
        'telefone_principal' => '(38) 98888-1111',
        'endereco_residencial' => 'Comunidade Rural São Francisco',
        'bairro_comunidade' => 'Zona Rural',
        'zona' => 'RURAL',
    ]);

    $this->filho1 = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'LUCAS MENDES SILVA',
        'data_nascimento' => '2015-05-10',
        'status' => 'ATIVO',
    ]);

    $this->filho2 = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'GABRIEL MENDES SILVA',
        'data_nascimento' => '2017-08-20',
        'status' => 'ATIVO',
    ]);
});

test('pode listar solicitacoes de rematricula autenticado com estatisticas', function () {
    $response = $this->actingAs($this->user)->get(route('admin.rematriculas.index'));
    $response->assertStatus(200);
});

test('pode homologar solicitacao familiar com multiplos irmaos alocando vagas e termos (RN-09, RN-01)', function () {
    $solicitacao = SolicitacaoRematricula::create([
        'responsavel_id' => $this->responsavel->id,
        'protocolo' => 'REM-2026-TEST1',
        'status' => 'PENDENTE',
    ]);

    SolicitacaoRematriculaItem::create([
        'solicitacao_rematricula_id' => $solicitacao->id,
        'aluno_id' => $this->filho1->id,
        'escola_id' => $this->escola->id,
        'linha_id' => $this->linha->id,
        'turno' => 'MANHA',
        'status' => 'PENDENTE',
    ]);

    SolicitacaoRematriculaItem::create([
        'solicitacao_rematricula_id' => $solicitacao->id,
        'aluno_id' => $this->filho2->id,
        'escola_id' => $this->escola->id,
        'linha_id' => $this->linha->id,
        'turno' => 'MANHA',
        'status' => 'PENDENTE',
    ]);

    $response = $this->actingAs($this->user)->post(route('admin.rematriculas.deferir', $solicitacao->id));

    $response->assertRedirect(route('admin.rematriculas.index'));

    $solicitacao->refresh();
    expect($solicitacao->status)->toBe('HOMOLOGADO');
    expect($solicitacao->homologado_por_user_id)->toBe($this->user->id);

    // Deve ter criado Matrícula Transporte com Termo de Autorização para ambos os irmãos
    $this->assertDatabaseHas('matriculas_transporte', [
        'aluno_id' => $this->filho1->id,
        'linha_id' => $this->linha->id,
        'ano_letivo' => 2026,
        'status_vaga' => 'ATIVA',
    ]);

    $this->assertDatabaseHas('matriculas_transporte', [
        'aluno_id' => $this->filho2->id,
        'linha_id' => $this->linha->id,
        'ano_letivo' => 2026,
        'status_vaga' => 'ATIVA',
    ]);
});

test('redireciona para fila de espera quando a linha esta na capacidade maxima (RN-02)', function () {
    // Capacidade do veículo da linha ajustada para 2. Vamos preencher 2 vagas prévias
    $this->veiculo->update(['capacidade_passageiros' => 2]);

    MatriculaTransporte::create([
        'aluno_id' => $this->filho1->id,
        'escola_id' => $this->escola->id,
        'linha_id' => $this->linha->id,
        'ano_letivo' => 2026,
        'turno' => 'MANHA',
        'status_vaga' => 'ATIVA',
        'numero_termo_anual' => 'TRM-2026-9001',
        'data_inicio' => now(),
    ]);

    $outroAluno = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'OUTRO ALUNO JA OCUPANDO',
        'data_nascimento' => '2016-01-01',
        'status' => 'ATIVO',
    ]);

    MatriculaTransporte::create([
        'aluno_id' => $outroAluno->id,
        'escola_id' => $this->escola->id,
        'linha_id' => $this->linha->id,
        'ano_letivo' => 2026,
        'turno' => 'MANHA',
        'status_vaga' => 'ATIVA',
        'numero_termo_anual' => 'TRM-2026-9002',
        'data_inicio' => now(),
    ]);

    // Agora uma nova solicitação para o filho 2
    $solicitacao = SolicitacaoRematricula::create([
        'responsavel_id' => $this->responsavel->id,
        'protocolo' => 'REM-2026-FILA',
        'status' => 'PENDENTE',
    ]);

    $item = SolicitacaoRematriculaItem::create([
        'solicitacao_rematricula_id' => $solicitacao->id,
        'aluno_id' => $this->filho2->id,
        'escola_id' => $this->escola->id,
        'linha_id' => $this->linha->id,
        'turno' => 'MANHA',
        'status' => 'PENDENTE',
    ]);

    $response = $this->actingAs($this->user)->post(route('admin.rematriculas.deferir', $solicitacao->id));

    $response->assertRedirect(route('admin.rematriculas.index'));

    // Deve ter registrado na Fila de Espera
    $this->assertDatabaseHas('filas_espera', [
        'linha_id' => $this->linha->id,
        'aluno_id' => $this->filho2->id,
        'status' => 'AGUARDANDO',
        'posicao' => 1,
    ]);

    $item->refresh();
    expect($item->status)->toBe('FILA_ESPERA');
});

test('pode indeferir solicitacao com justificativa legal', function () {
    $solicitacao = SolicitacaoRematricula::create([
        'responsavel_id' => $this->responsavel->id,
        'protocolo' => 'REM-2026-RECUSA',
        'status' => 'PENDENTE',
    ]);

    $item = SolicitacaoRematriculaItem::create([
        'solicitacao_rematricula_id' => $solicitacao->id,
        'aluno_id' => $this->filho1->id,
        'escola_id' => $this->escola->id,
        'linha_id' => $this->linha->id,
        'turno' => 'MANHA',
        'status' => 'PENDENTE',
    ]);

    $response = $this->actingAs($this->user)->post(route('admin.rematriculas.indeferir', $solicitacao->id), [
        'motivo_recusa' => 'Endereço fornecido não pertence ao zoneamento rural atendido por esta rota.',
    ]);

    $response->assertRedirect(route('admin.rematriculas.index'));

    $solicitacao->refresh();
    expect($solicitacao->status)->toBe('RECUSADO');
    expect($solicitacao->observacoes)->toContain('não pertence ao zoneamento rural');

    $item->refresh();
    expect($item->status)->toBe('RECUSADO');
});

test('rejeita indeferimento sem justificativa minima', function () {
    $solicitacao = SolicitacaoRematricula::create([
        'responsavel_id' => $this->responsavel->id,
        'protocolo' => 'REM-2026-ERR',
        'status' => 'PENDENTE',
    ]);

    $response = $this->actingAs($this->user)->post(route('admin.rematriculas.indeferir', $solicitacao->id), [
        'motivo_recusa' => '',
    ]);

    $response->assertSessionHasErrors('motivo_recusa');
});
