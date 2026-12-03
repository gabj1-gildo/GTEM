<?php

use App\Actions\Student\CreateStudentAction;
use App\Models\AnoLetivo;
use App\Models\Aluno;
use App\Models\Escola;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\Responsavel;
use App\Models\User;
use App\Models\Veiculo;
use Database\Seeders\AnoLetivoSeeder;

beforeEach(function () {
    $this->seed(AnoLetivoSeeder::class);
    $this->user = User::factory()->create();
    $this->escola = Escola::firstOrCreate(['nome' => 'E.M. TESTE PIRAPORA'], ['rede' => 'MUNICIPAL']);
});

test('anos letivos iniciais estao configurados', function () {
    expect(AnoLetivo::where('ano', 2025)->first()->status)->toBe('ENCERRADO');
    expect(AnoLetivo::where('ano', 2026)->first()->ativo)->toBeTrue();
    expect(AnoLetivo::where('ano', 2027)->first()->status)->toBe('PLANEJAMENTO');

    $ativo = AnoLetivo::getAtivo();
    expect($ativo->ano)->toBe(2026);
});

test('usuario pode alternar ano letivo selecionado na sessao', function () {
    $response = $this->actingAs($this->user)
        ->post(route('ano-letivo.selecionar'), ['ano' => 2027]);

    $response->assertRedirect();
    $response->assertSessionHas('ano_letivo_selecionado', 2027);
});

test('recadastro de estudante em novo ano letivo reaproveita aluno sem duplicar cpf', function () {
    $veiculo = Veiculo::create([
        'placa' => 'ANO1001',
        'modelo' => 'VOLARE',
        'marca' => 'MARCOPOLO',
        'ano_fabricacao' => 2021,
        'ano_modelo' => 2022,
        'tipo' => 'MICROONIBUS',
        'capacidade_passageiros' => 20,
        'km_atual' => 45000,
        'status' => 'ATIVO',
    ]);

    $linha = Linha::create([
        'nome' => 'ROTA BURITIS - PIRAPORA',
        'tipo_itinerario' => 'RURAL',
        'km_estimada' => 35,
        'veiculo_id' => $veiculo->id,
    ]);

    $action = app(CreateStudentAction::class);

    // 1. Cadastra o aluno no ano de 2026
    $res2026 = $action->execute([
        'ano_letivo' => 2026,
        'nome' => 'PEDRO HENRIQUE SILVA',
        'cpf' => '123.456.789-00',
        'data_nascimento' => '2014-05-10',
        'responsavel_nome' => 'MARIA SILVA',
        'responsavel_cpf' => '987.654.321-00',
        'responsavel_telefone' => '(38) 99999-1111',
        'responsavel_endereco' => 'Fazenda Buritis',
        'responsavel_bairro' => 'Buritis de Baixo',
        'responsavel_zona' => 'RURAL',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
        'serie' => '5º Ano',
    ]);

    expect($res2026['em_espera'])->toBeFalse();
    $alunoId = $res2026['aluno']->id;

    // 2. Bloqueia tentativa de duplicar cadastro permanente com o mesmo CPF via CreateStudentAction
    expect(fn () => $action->execute([
        'ano_letivo' => 2027,
        'nome' => 'PEDRO HENRIQUE SILVA',
        'cpf' => '123.456.789-00',
        'data_nascimento' => '2014-05-10',
        'responsavel_nome' => 'MARIA SILVA',
        'responsavel_cpf' => '987.654.321-00',
        'responsavel_telefone' => '(38) 99999-1111',
        'responsavel_endereco' => 'Fazenda Buritis',
        'responsavel_bairro' => 'Buritis de Baixo',
        'responsavel_zona' => 'RURAL',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
        'serie' => '6º Ano',
    ]))->toThrow(\Illuminate\Validation\ValidationException::class);

    // 3. No ano seguinte (2027), a rematrícula oficial reaproveita o mesmo Aluno (sem duplicar CPF) e cria matrícula isolada em 2027
    $alunoExistente = Aluno::findOrFail($alunoId);
    $solicitacao2027 = \App\Models\SolicitacaoRematricula::create([
        'responsavel_id' => $alunoExistente->responsavel_id,
        'protocolo' => 'GTEM-0001/2027-R',
        'ano_letivo_alvo' => 2027,
        'status' => 'PENDENTE',
    ]);
    \App\Models\SolicitacaoRematriculaItem::create([
        'solicitacao_rematricula_id' => $solicitacao2027->id,
        'aluno_id' => $alunoId,
        'escola_id' => $this->escola->id,
        'linha_id' => $linha->id,
        'turno' => 'MANHA',
        'serie' => '6º Ano',
        'status' => 'PENDENTE',
    ]);

    $this->actingAs($this->user);
    $homologateAction = app(\App\Actions\AdminRematricula\HomologateRematriculaAction::class);
    $homologateAction->execute($solicitacao2027);

    // O Aluno deve ser exatamente o mesmo (cadastro permanente)
    expect(Aluno::where('cpf', '12345678900')->count())->toBe(1);

    // Devem existir 2 matrículas de transporte distintas para anos letivos diferentes
    $matricula2026 = MatriculaTransporte::where('aluno_id', $alunoId)->where('ano_letivo', 2026)->first();
    $matricula2027 = MatriculaTransporte::where('aluno_id', $alunoId)->where('ano_letivo', 2027)->first();

    expect($matricula2026)->not->toBeNull();
    expect($matricula2026->serie)->toBe('5º Ano');
    expect($matricula2026->status_vaga)->toBe('ATIVA');

    expect($matricula2027)->not->toBeNull();
    expect($matricula2027->ano_letivo)->toBe(2027);
    expect($matricula2027->status_vaga)->toBe('ATIVA');

    // Histórico de matrículas do estudante possui 2 registros
    $aluno = Aluno::find($alunoId);
    expect($aluno->matriculasTransporte)->toHaveCount(2);
});

test('calculo de lotacao e vagas respeita estritamente o ano letivo', function () {
    // Cria veículo com capacidade para apenas 1 passageiro
    $veiculo = Veiculo::create([
        'placa' => 'ANO2026',
        'modelo' => 'Van Escolar',
        'marca' => 'RENAULT',
        'tipo' => 'VAN',
        'capacidade_passageiros' => 1,
        'km_atual' => 10000,
        'ano_fabricacao' => 2024,
        'ano_modelo' => 2025,
        'status' => 'ATIVO',
    ]);

    $linha = Linha::create([
        'nome' => 'Rota Teste Ano Letivo',
        'veiculo_id' => $veiculo->id,
        'tipo_itinerario' => 'RURAL',
        'km_estimada' => 20,
        'turno' => 'MANHA',
    ]);

    $action = app(CreateStudentAction::class);

    // Ocupa a única vaga em 2026
    $res1 = $action->execute([
        'ano_letivo' => 2026,
        'nome' => 'ALUNO 2026',
        'cpf' => '111.111.111-11',
        'data_nascimento' => '2015-01-01',
        'responsavel_nome' => 'RESP 1',
        'responsavel_telefone' => '38999990001',
        'responsavel_endereco' => 'Rua A',
        'responsavel_bairro' => 'Centro',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
    ]);
    expect($res1['em_espera'])->toBeFalse();

    // Segundo aluno em 2026 na mesma linha -> FILA DE ESPERA
    $res2 = $action->execute([
        'ano_letivo' => 2026,
        'nome' => 'ALUNO 2026 EXCEDENTE',
        'cpf' => '222.222.222-22',
        'data_nascimento' => '2015-02-02',
        'responsavel_nome' => 'RESP 2',
        'responsavel_telefone' => '38999990002',
        'responsavel_endereco' => 'Rua B',
        'responsavel_bairro' => 'Centro',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
    ]);
    expect($res2['em_espera'])->toBeTrue();

    // No ano letivo 2027, as vagas de 2026 não bloqueiam a rota
    $res3 = $action->execute([
        'ano_letivo' => 2027,
        'nome' => 'ALUNO 2027 NOVO',
        'cpf' => '333.333.333-33',
        'data_nascimento' => '2015-03-03',
        'responsavel_nome' => 'RESP 3',
        'responsavel_telefone' => '38999990003',
        'responsavel_endereco' => 'Rua C',
        'responsavel_bairro' => 'Centro',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
    ]);
    expect($res3['em_espera'])->toBeFalse();
});

test('filtro de alunos por ano letivo isola matriculados do ano correspondente', function () {
    $veiculo = Veiculo::create([
        'placa' => 'ANO9999',
        'modelo' => 'MICRO',
        'marca' => 'VOLKS',
        'tipo' => 'MICROONIBUS',
        'capacidade_passageiros' => 20,
        'km_atual' => 10000,
        'ano_fabricacao' => 2022,
        'ano_modelo' => 2023,
        'status' => 'ATIVO',
    ]);

    $linha = Linha::create([
        'nome' => 'ROTA FILTRO TESTE',
        'tipo_itinerario' => 'RURAL',
        'km_estimada' => 15,
        'veiculo_id' => $veiculo->id,
    ]);

    $action = app(CreateStudentAction::class);

    $action->execute([
        'ano_letivo' => 2026,
        'nome' => 'ESTUDANTE APENAS 2026',
        'cpf' => '444.444.444-44',
        'data_nascimento' => '2015-04-04',
        'responsavel_nome' => 'RESP 4',
        'responsavel_telefone' => '38999990004',
        'responsavel_endereco' => 'Rua D',
        'responsavel_bairro' => 'Centro',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
    ]);

    $action->execute([
        'ano_letivo' => 2027,
        'nome' => 'ESTUDANTE APENAS 2027',
        'cpf' => '555.555.555-55',
        'data_nascimento' => '2015-05-05',
        'responsavel_nome' => 'RESP 5',
        'responsavel_telefone' => '38999990005',
        'responsavel_endereco' => 'Rua E',
        'responsavel_bairro' => 'Centro',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
    ]);

    // 1. Filtrando por 2026
    $res2026 = $this->actingAs($this->user)->get(route('alunos.index', ['ano_letivo' => 2026]));
    $res2026->assertStatus(200);
    $res2026->assertInertia(fn ($page) => $page
        ->component('Students/Index')
        ->where('filters.ano_letivo', 2026)
        ->has('students.data', 1)
        ->where('students.data.0.nome', 'ESTUDANTE APENAS 2026')
        ->where('students.data.0.matricula_ativa.ano_letivo', 2026)
    );

    // 2. Filtrando por 2027
    $res2027 = $this->actingAs($this->user)->get(route('alunos.index', ['ano_letivo' => 2027]));
    $res2027->assertStatus(200);
    $res2027->assertInertia(fn ($page) => $page
        ->component('Students/Index')
        ->where('filters.ano_letivo', 2027)
        ->has('students.data', 1)
        ->where('students.data.0.nome', 'ESTUDANTE APENAS 2027')
        ->where('students.data.0.matricula_ativa.ano_letivo', 2027)
    );

    // 3. Filtrando por TODOS
    $resTodos = $this->actingAs($this->user)->get(route('alunos.index', ['ano_letivo' => 'TODOS']));
    $resTodos->assertStatus(200);
    $resTodos->assertInertia(fn ($page) => $page
        ->component('Students/Index')
        ->where('filters.ano_letivo', 'TODOS')
        ->has('students.data', 2)
    );
});

test('dashboard isola contagem de alunos e ocupacao conforme ano letivo selecionado', function () {
    $veiculo = Veiculo::create([
        'placa' => 'DASH001',
        'modelo' => 'VAN',
        'marca' => 'FIAT',
        'tipo' => 'VAN',
        'capacidade_passageiros' => 10,
        'km_atual' => 10000,
        'ano_fabricacao' => 2022,
        'ano_modelo' => 2023,
        'status' => 'ATIVO',
    ]);

    $linha = Linha::create([
        'nome' => 'ROTA DASHBOARD TESTE',
        'tipo_itinerario' => 'RURAL',
        'km_estimada' => 10,
        'veiculo_id' => $veiculo->id,
    ]);

    $action = app(CreateStudentAction::class);
    $action->execute([
        'ano_letivo' => 2026,
        'nome' => 'ALUNO ANO 2026',
        'cpf' => '666.666.666-66',
        'data_nascimento' => '2015-06-06',
        'responsavel_nome' => 'RESP 6',
        'responsavel_telefone' => '38999990006',
        'responsavel_endereco' => 'Rua F',
        'responsavel_bairro' => 'Centro',
        'linha_id' => $linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
    ]);

    // Com ano 2026 na sessão
    session(['ano_letivo_selecionado' => 2026]);
    $dashMetricsAction = app(\App\Actions\Dashboard\GetDashboardMetricsAction::class);
    $metrics2026 = $dashMetricsAction->execute();
    expect($metrics2026['total_alunos'])->toBe(1);

    // Com ano 2027 na sessão (ainda sem alunos matriculados nesta rota)
    session(['ano_letivo_selecionado' => 2027]);
    $metrics2027 = $dashMetricsAction->execute();
    expect($metrics2027['total_alunos'])->toBe(0);
});

test('usuario autenticado pode visualizar lista de anos letivos', function () {
    $response = $this->actingAs($this->user)->get(route('anos-letivos.index'));
    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('AnosLetivos/Index')
        ->has('anosLetivos')
        ->has('stats')
    );
});

test('usuario pode cadastrar um novo ano letivo', function () {
    $response = $this->actingAs($this->user)->post(route('anos-letivos.store'), [
        'ano' => 2028,
        'nome' => 'Ano Letivo 2028',
        'data_inicio' => '2028-02-01',
        'data_fim' => '2028-12-15',
        'dias_letivos' => 200,
        'status' => 'PLANEJAMENTO',
        'ativo' => false,
        'permite_rematricula' => false,
    ]);

    $response->assertRedirect(route('anos-letivos.index'));
    $this->assertDatabaseHas('anos_letivos', [
        'ano' => 2028,
        'nome' => 'Ano Letivo 2028',
        'status' => 'PLANEJAMENTO',
    ]);
});

test('usuario pode atualizar um ano letivo existente', function () {
    $ano2027 = AnoLetivo::where('ano', 2027)->first();

    $response = $this->actingAs($this->user)->put(route('anos-letivos.update', $ano2027->id), [
        'nome' => 'Ano Letivo 2027 SEMED Atualizado',
        'data_inicio' => '2027-02-05',
        'data_fim' => '2027-12-20',
        'dias_letivos' => 202,
        'status' => 'ABERTO',
        'ativo' => false,
        'permite_rematricula' => true,
    ]);

    $response->assertRedirect(route('anos-letivos.index'));
    expect($ano2027->fresh()->nome)->toBe('Ano Letivo 2027 SEMED Atualizado');
    expect($ano2027->fresh()->status)->toBe('ABERTO');
    expect($ano2027->fresh()->permite_rematricula)->toBeTrue();
});

test('usuario pode definir um ano letivo como ativo oficial e desativar os demais', function () {
    $ano2027 = AnoLetivo::where('ano', 2027)->first();
    expect($ano2027->ativo)->toBeFalse();

    $response = $this->actingAs($this->user)->post(route('anos-letivos.tornar-ativo', $ano2027->id));
    $response->assertRedirect();

    expect($ano2027->fresh()->ativo)->toBeTrue();
    expect(AnoLetivo::where('ano', 2026)->first()->ativo)->toBeFalse();
    expect(session('ano_letivo_selecionado'))->toBe(2027);
});

test('usuario pode alternar permissao de rematricula de um ano letivo', function () {
    $ano2027 = AnoLetivo::where('ano', 2027)->first();
    $inicial = $ano2027->permite_rematricula;

    $response = $this->actingAs($this->user)->post(route('anos-letivos.toggle-rematricula', $ano2027->id));
    $response->assertRedirect();

    expect($ano2027->fresh()->permite_rematricula)->toBe(!$inicial);
});


