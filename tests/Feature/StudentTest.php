<?php

use App\Models\Aluno;
use App\Models\Escola;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\Responsavel;
use App\Models\User;
use App\Models\Veiculo;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->escola = Escola::firstOrCreate(['nome' => 'E.M. TESTE PIRAPORA'], ['rede' => 'MUNICIPAL']);
    $this->responsavel = Responsavel::firstOrCreate(
        ['nome' => 'MARIA SILVA RESPONSAVEL'],
        [
            'telefone_principal' => '(38) 99999-1111',
            'endereco_residencial' => 'Fazenda Boa Vista',
            'bairro_comunidade' => 'ZONA RURAL',
            'zona' => 'RURAL',
        ]
    );
});

test('pode listar estudantes cadastrados', function () {
    $response = $this->actingAs($this->user)->get(route('alunos.index'));
    $response->assertStatus(200);
});

test('cadastra aluno e aloca na vaga quando ha capacidade', function () {
    $veiculo = Veiculo::create([
        'placa' => 'BUS1001',
        'modelo' => 'VOLARE',
        'marca' => 'MARCOPOLO',
        'ano_fabricacao' => 2021,
        'tipo' => 'MICROONIBUS',
        'capacidade_passageiros' => 30,
        'frota' => 'PROPRIA',
        'km_atual' => 50000,
        'status' => 'OPERACIONAL',
    ]);

    $linha = Linha::create([
        'nome' => 'ROTA TESTE CAPACIDADE',
        'tipo_itinerario' => 'RURAL',
        'veiculo_id' => $veiculo->id,
    ]);

    $response = $this->actingAs($this->user)->post(route('alunos.store'), [
        'nome' => 'CARLOS EDUARDO SILVA',
        'data_nascimento' => '2015-05-10',
        'sexo' => 'MASCULINO',
        'cor_raca' => 'PARDA',
        'telefone_contato' => '(38) 99999-1111',
        'endereco' => 'Fazenda Boa Vista',
        'bairro' => 'ZONA RURAL',
        'cidade' => 'Pirapora',
        'parentesco_responsavel' => 'MAE',
        'responsavel_nome' => 'MARIA SILVA RESPONSAVEL',
        'responsavel_cpf' => '529.982.247-25',
        'responsavel_telefone' => '(38) 99999-1111',
        'responsavel_endereco' => 'Fazenda Boa Vista',
        'responsavel_bairro' => 'ZONA RURAL',
        'responsavel_zona' => 'RURAL',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
        'serie' => '5º Ano',
    ]);

    $response->assertRedirect(route('alunos.index'));
    $this->assertDatabaseHas('alunos', ['nome' => 'CARLOS EDUARDO SILVA', 'status' => 'ATIVO']);
    $this->assertDatabaseHas('matriculas_transporte', ['linha_id' => $linha->id, 'status_vaga' => 'ATIVA']);
});

test('aciona fila de espera quando veiculo atinge lotacao maxima RN-01 e RN-02', function () {
    $veiculoPequeno = Veiculo::create([
        'placa' => 'VAN0001',
        'modelo' => 'DUCATO',
        'marca' => 'FIAT',
        'ano_fabricacao' => 2020,
        'tipo' => 'VAN',
        'capacidade_passageiros' => 1,
        'frota' => 'PROPRIA',
        'km_atual' => 20000,
        'status' => 'OPERACIONAL',
    ]);

    $linha = Linha::create([
        'nome' => 'ROTA VAN PEQUENA',
        'tipo_itinerario' => 'RURAL',
        'veiculo_id' => $veiculoPequeno->id,
    ]);

    // Ocupa a única vaga com o primeiro aluno
    $aluno1 = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'PRIMEIRO ALUNO',
        'data_nascimento' => '2016-01-01',
        'status' => 'ATIVO',
    ]);

    MatriculaTransporte::create([
        'aluno_id' => $aluno1->id,
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'ano_letivo' => 2026,
        'numero_termo_anual' => '999/2026',
        'turno' => 'MANHA',
        'status_vaga' => 'ATIVA',
        'data_inicio' => now(),
    ]);

    // Tenta matricular 2º aluno (excede capacidade)
    $response = $this->actingAs($this->user)->post(route('alunos.store'), [
        'nome' => 'SEGUNDO ALUNO FILA',
        'data_nascimento' => '2016-02-02',
        'sexo' => 'FEMININO',
        'cor_raca' => 'PARDA',
        'telefone_contato' => '(38) 99999-2222',
        'endereco' => 'Fazenda Boa Vista',
        'bairro' => 'ZONA RURAL',
        'cidade' => 'Pirapora',
        'parentesco_responsavel' => 'MAE',
        'responsavel_nome' => 'MAE SEGUNDO ALUNO',
        'responsavel_cpf' => '529.982.247-25',
        'responsavel_telefone' => '(38) 99999-2222',
        'responsavel_endereco' => 'Fazenda Boa Vista',
        'responsavel_bairro' => 'ZONA RURAL',
        'responsavel_zona' => 'RURAL',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
        'serie' => '3º Ano',
    ]);

    $response->assertRedirect(route('alunos.index'));
    $this->assertDatabaseHas('alunos', ['nome' => 'SEGUNDO ALUNO FILA', 'status' => 'EM_ESPERA']);
    $this->assertDatabaseHas('filas_espera', ['linha_id' => $linha->id, 'posicao' => 1, 'status' => 'AGUARDANDO']);
});

test('pode atualizar dados do estudante e sua matricula', function () {
    $aluno = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'ALUNO PARA ATUALIZAR',
        'data_nascimento' => '2014-04-04',
        'status' => 'ATIVO',
    ]);

    $linha = Linha::create([
        'nome' => 'ROTA ATUALIZADA',
        'tipo_itinerario' => 'RURAL',
    ]);

    $matricula = MatriculaTransporte::create([
        'aluno_id' => $aluno->id,
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'ano_letivo' => 2026,
        'numero_termo_anual' => '888/2026',
        'turno' => 'MANHA',
        'status_vaga' => 'ATIVA',
        'data_inicio' => now(),
    ]);

    $response = $this->actingAs($this->user)->put(route('alunos.update', $aluno->id), [
        'nome' => 'ALUNO COM NOME NOVO',
        'data_nascimento' => '2014-04-04',
        'sexo' => 'MASCULINO',
        'cor_raca' => 'BRANCA',
        'telefone_contato' => '(38) 99999-1111',
        'endereco' => 'Nova Fazenda',
        'bairro' => 'ZONA RURAL',
        'cidade' => 'Pirapora',
        'parentesco_responsavel' => 'MAE',
        'responsavel_nome' => 'MARIA SILVA RESPONSAVEL',
        'responsavel_cpf' => '529.982.247-25',
        'responsavel_telefone' => '(38) 99999-1111',
        'responsavel_endereco' => 'Nova Fazenda',
        'responsavel_bairro' => 'ZONA RURAL',
        'responsavel_zona' => 'RURAL',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'TARDE',
        'serie' => '7º Ano',
        'status' => 'ATIVO',
    ]);

    $response->assertRedirect(route('alunos.index'));
    $this->assertDatabaseHas('alunos', ['id' => $aluno->id, 'nome' => 'ALUNO COM NOME NOVO']);
    $this->assertDatabaseHas('matriculas_transporte', ['id' => $matricula->id, 'turno' => 'TARDE']);
});

test('inativa matricula e libera vaga no transporte escolar RN-01 e RN-02', function () {
    $aluno = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'ALUNO A SER INATIVADO',
        'data_nascimento' => '2013-03-03',
        'status' => 'ATIVO',
    ]);

    $linha = Linha::create([
        'nome' => 'ROTA PARA LIBERAR VAGA',
        'tipo_itinerario' => 'RURAL',
    ]);

    $matricula = MatriculaTransporte::create([
        'aluno_id' => $aluno->id,
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'ano_letivo' => 2026,
        'numero_termo_anual' => '777/2026',
        'turno' => 'MANHA',
        'status_vaga' => 'ATIVA',
        'data_inicio' => now(),
    ]);

    $response = $this->actingAs($this->user)->delete(route('alunos.destroy', $aluno->id), [
        'motivo' => 'DESISTENTE',
        'justificativa' => 'Mudança de endereço',
        'excluir_cadastro' => false,
    ]);

    $response->assertRedirect(route('alunos.index'));
    expect($aluno->fresh()->status)->toBe('DESISTENTE');
    expect($matricula->fresh()->status_vaga)->toBe('DESISTENTE');
});

test('motorista recebe apenas dados essenciais de embarque sem dados sensiveis nem acesso ao termo ou prontuario', function () {
    $motoristaModel = \App\Models\Motorista::create([
        'nome' => 'CONDUTOR ROTA TESTE',
        'cpf' => '12398745600',
        'numero_cnh' => '00998877665',
        'categoria_cnh' => 'AD',
        'validade_cnh' => now()->addYear()->toDateString(),
        'status' => 'ATIVO',
    ]);

    $motoristaUser = User::factory()->create([
        'role' => 'motorista',
        'motorista_id' => $motoristaModel->id,
        'ativo' => true,
    ]);

    $linhaVinculada = Linha::create([
        'nome' => 'ROTA DO MOTORISTA 01',
        'tipo_itinerario' => 'RURAL',
        'ano_letivo' => 2026,
        'motorista_titular_id' => $motoristaModel->id,
    ]);

    $aluno = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'PASSAGEIRO ESSENCIAL',
        'cpf' => '55544433322',
        'data_nascimento' => '2014-05-10',
        'necessidades_especiais' => true,
        'detalhes_medicos' => 'Laudo clínico confidencial CID-10',
        'endereco' => 'Rua Confidencial, 999',
        'status' => 'ATIVO',
    ]);

    MatriculaTransporte::create([
        'aluno_id' => $aluno->id,
        'linha_id' => $linhaVinculada->id,
        'escola_id' => $this->escola->id,
        'ano_letivo' => 2026,
        'numero_termo_anual' => '0099/2026',
        'identificador_matricula' => 'GTEM-0099/01',
        'turno' => 'MANHA',
        'serie' => '5º Ano',
        'ponto_embarque' => 'Porteira Principal Km 4',
        'status_vaga' => 'ATIVA',
        'termo_assinado_path' => 'termos_assinados/2026/termo_99.pdf',
        'data_inicio' => now(),
    ]);

    $response = $this->actingAs($motoristaUser)->get(route('alunos.index', ['ano_letivo' => 2026]));

    $response->assertStatus(200);
    $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->component('Students/Index')
        ->has('students.data', 1)
        ->where('students.data.0.nome', 'PASSAGEIRO ESSENCIAL')
        ->where('students.data.0.necessidades_especiais', true)
        ->where('students.data.0.cpf', null)
        ->where('students.data.0.data_nascimento', '')
        ->where('students.data.0.detalhes_medicos', null)
        ->where('students.data.0.responsavel.cpf', null)
        ->where('students.data.0.responsavel.endereco_residencial', '')
        ->where('students.data.0.matricula_ativa.ponto_embarque', 'Porteira Principal Km 4')
        ->where('students.data.0.matricula_ativa.termo_assinado_path', null)
        ->where('students.data.0.matricula_ativa.numero_termo_anual', '')
    );

    // Bloqueia acesso direto ao prontuário completo e a todas as rotas de termos
    $this->actingAs($motoristaUser)->get(route('alunos.show', $aluno->id))->assertStatus(403);
    $this->actingAs($motoristaUser)->get(route('alunos.termo-pdf', $aluno->id))->assertStatus(403);
    $this->actingAs($motoristaUser)->get(route('alunos.termo-dados', $aluno->id))->assertStatus(403);
    $this->actingAs($motoristaUser)->get(route('alunos.termo-assinado.show', $aluno->id))->assertStatus(403);
    $this->actingAs($motoristaUser)->post(route('alunos.termo-assinado.store', $aluno->id), [])->assertStatus(403);
});

test('monitor recebe apenas dados essenciais de embarque ocultando dados sensiveis LGPD e bloqueia 403 em prontuario e termos', function () {
    $monitorModel = \App\Models\Monitor::create([
        'nome' => 'MONITORA ROTA TESTE',
        'cpf' => '39053344705',
        'matricula_funcional' => 'MON-2026',
        'telefone' => '(38) 99876-5432',
        'status' => 'ATIVO',
    ]);

    $monitorUser = User::factory()->create([
        'role' => 'monitor',
        'monitor_id' => $monitorModel->id,
        'ativo' => true,
    ]);

    $linhaMonitor = Linha::create([
        'nome' => 'ROTA DO MONITOR 01',
        'tipo_itinerario' => 'RURAL',
        'ano_letivo' => 2026,
        'monitor_titular_id' => $monitorModel->id,
    ]);

    $aluno = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'ESTUDANTE ROTA MONITOR',
        'cpf' => '11144477735',
        'data_nascimento' => '2015-03-22',
        'necessidades_especiais' => true,
        'detalhes_medicos' => 'Alergia medicamentosa restrita',
        'endereco' => 'Fazenda Sigilosa, Lote 12',
        'status' => 'ATIVO',
    ]);

    MatriculaTransporte::create([
        'aluno_id' => $aluno->id,
        'linha_id' => $linhaMonitor->id,
        'escola_id' => $this->escola->id,
        'ano_letivo' => 2026,
        'numero_termo_anual' => '0120/2026',
        'identificador_matricula' => 'GTEM-0120/01',
        'turno' => 'TARDE',
        'serie' => '4º Ano',
        'ponto_embarque' => 'Trevo Principal Km 8',
        'status_vaga' => 'ATIVA',
        'termo_assinado_path' => 'termos_assinados/2026/termo_120.pdf',
        'data_inicio' => now(),
    ]);

    $response = $this->actingAs($monitorUser)->get(route('alunos.index', ['ano_letivo' => 2026]));

    $response->assertStatus(200);
    $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->component('Students/Index')
        ->has('students.data', 1)
        ->where('students.data.0.nome', 'ESTUDANTE ROTA MONITOR')
        ->where('students.data.0.necessidades_especiais', true)
        ->where('students.data.0.cpf', null)
        ->where('students.data.0.data_nascimento', '')
        ->where('students.data.0.detalhes_medicos', null)
        ->where('students.data.0.responsavel.nome', 'MARIA SILVA RESPONSAVEL')
        ->where('students.data.0.responsavel.cpf', null)
        ->where('students.data.0.responsavel.endereco_residencial', '')
        ->where('students.data.0.matricula_ativa.ponto_embarque', 'Trevo Principal Km 8')
        ->where('students.data.0.matricula_ativa.linha.nome', 'ROTA DO MONITOR 01')
        ->where('students.data.0.matricula_ativa.termo_assinado_path', null)
        ->where('students.data.0.matricula_ativa.numero_termo_anual', '')
    );

    $this->actingAs($monitorUser)->get(route('alunos.show', $aluno->id))->assertStatus(403);
    $this->actingAs($monitorUser)->get(route('alunos.termo-pdf', $aluno->id))->assertStatus(403);
    $this->actingAs($monitorUser)->get(route('alunos.termo-dados', $aluno->id))->assertStatus(403);
    $this->actingAs($monitorUser)->get(route('alunos.termo-assinado.show', $aluno->id))->assertStatus(403);
    $this->actingAs($monitorUser)->post(route('alunos.termo-assinado.store', $aluno->id), [])->assertStatus(403);
});
