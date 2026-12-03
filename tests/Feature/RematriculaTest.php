<?php

use App\Models\Aluno;
use App\Models\Escola;
use App\Models\Linha;
use App\Models\Responsavel;
use App\Models\SolicitacaoRematricula;
use App\Models\SolicitacaoRematriculaItem;

test('portal publico de rematricula pode ser acessado sem autenticacao', function () {
    $response = $this->get(route('rematricula.index'));
    $response->assertStatus(200);
});

test('pode autenticar responsavel apenas com CPF e codigo familiar mesmo sem data de nascimento e retorna solicitacoes ja registradas', function () {
    $escola = Escola::firstOrCreate(['nome' => 'E.M. CONSULTA FAMILIAR'], ['rede' => 'MUNICIPAL']);
    $linha = Linha::firstOrCreate(['nome' => 'LINHA CONSULTA FAMILIAR'], ['tipo_itinerario' => 'RURAL']);

    $responsavel = Responsavel::create([
        'nome' => 'MARIA DAS DORES TESTE',
        'cpf' => '12345678901',
        'data_nascimento' => null, // Comum em cadastros importados de planilhas legadas
        'codigo_acesso' => 'GTEM-0042',
        'telefone_principal' => '(38) 99999-3333',
        'endereco_residencial' => 'Fazenda Palmeiras',
        'bairro_comunidade' => 'ZONA RURAL',
        'zona' => 'RURAL',
    ]);

    $aluno1 = Aluno::create([
        'responsavel_id' => $responsavel->id,
        'nome' => 'IRMAO UM',
        'data_nascimento' => '2016-01-10',
        'status' => 'ATIVO',
    ]);

    $aluno2 = Aluno::create([
        'responsavel_id' => $responsavel->id,
        'nome' => 'IRMAO DOIS',
        'data_nascimento' => '2018-04-20',
        'status' => 'ATIVO',
    ]);

    $solExistente = SolicitacaoRematricula::create([
        'responsavel_id' => $responsavel->id,
        'protocolo' => 'GTEM-0042/2026-R',
        'ano_letivo_alvo' => 2026,
        'status' => 'PENDENTE',
    ]);

    SolicitacaoRematriculaItem::create([
        'solicitacao_rematricula_id' => $solExistente->id,
        'aluno_id' => $aluno1->id,
        'escola_id' => $escola->id,
        'linha_id' => $linha->id,
        'turno' => 'MANHA',
        'serie' => '4º Ano',
        'status' => 'PENDENTE',
    ]);

    // Aceita inclusive apenas os dígitos numéricos ("42" -> "GTEM-0042") sem exigir datas de nascimento
    $response = $this->postJson(route('rematricula.consultar'), [
        'cpf' => '123.456.789-01',
        'codigo_acesso' => '42',
    ]);

    $response->assertStatus(200);
    $response->assertJsonPath('nome', 'MARIA DAS DORES TESTE');
    $response->assertJsonPath('cpf', '123.***.***-01');
    $response->assertJsonCount(2, 'filhos');
    $response->assertJsonCount(1, 'solicitacoes_recentes');
    $response->assertJsonPath('solicitacoes_recentes.0.protocolo', 'GTEM-0042/2026-R');
});

test('falha na consulta quando o codigo de acesso familiar esta incorreto', function () {
    $responsavel = Responsavel::create([
        'nome' => 'JOAO TESTE ERRO',
        'cpf' => '22233344455',
        'codigo_acesso' => 'GTEM-0010',
        'telefone_principal' => '(38) 99999-1111',
        'endereco_residencial' => 'Centro',
        'bairro_comunidade' => 'Centro',
        'zona' => 'URBANA',
    ]);

    Aluno::create([
        'responsavel_id' => $responsavel->id,
        'nome' => 'FILHO TESTE',
        'data_nascimento' => '2015-06-12',
        'status' => 'ATIVO',
    ]);

    $response = $this->postJson(route('rematricula.consultar'), [
        'cpf' => '222.333.444-55',
        'codigo_acesso' => 'GTEM-9999',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('acesso');
});

test('bloqueia temporariamente apos 5 tentativas incorretas', function () {
    $responsavel = Responsavel::create([
        'nome' => 'CARLOS BLOQUEIO',
        'cpf' => '77788899900',
        'codigo_acesso' => 'GTEM-0077',
        'telefone_principal' => '(38) 99999-5555',
        'endereco_residencial' => 'Zona Rural',
        'bairro_comunidade' => 'Zona Rural',
        'zona' => 'RURAL',
    ]);

    Aluno::create([
        'responsavel_id' => $responsavel->id,
        'nome' => 'FILHO CARLOS',
        'data_nascimento' => '2014-02-15',
        'status' => 'ATIVO',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson(route('rematricula.consultar'), [
            'cpf' => '777.888.999-00',
            'codigo_acesso' => 'GTEM-990' . $i,
        ]);
    }

    $responsavel->refresh();
    expect($responsavel->bloqueado_ate)->not->toBeNull();
    expect($responsavel->tentativas_falhas)->toBe(5);

    // Tentativa com o código correto agora deve ser bloqueada durante a janela de 15 minutos
    $response = $this->postJson(route('rematricula.consultar'), [
        'cpf' => '777.888.999-00',
        'codigo_acesso' => 'GTEM-0077',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('acesso');
});

test('administrador pode regerar codigo de acesso familiar pelo modulo admin', function () {
    $user = \App\Models\User::factory()->create();

    $responsavel = Responsavel::create([
        'nome' => 'REGENERA TESTE',
        'cpf' => '88899900011',
        'codigo_acesso' => 'REM-OLD1',
        'tentativas_falhas' => 5,
        'bloqueado_ate' => now()->addMinutes(15),
        'telefone_principal' => '(38) 99999-6666',
        'endereco_residencial' => 'Centro',
        'bairro_comunidade' => 'Centro',
        'zona' => 'URBANA',
    ]);

    $response = $this->actingAs($user)->post(route('admin.rematriculas.regerar-codigo', $responsavel->id));

    $response->assertRedirect();
    $responsavel->refresh();

    expect($responsavel->codigo_acesso)->not->toBe('REM-OLD1');
    expect($responsavel->codigo_acesso)->toMatch('/^GTEM-\d{4}$/');
    expect($responsavel->tentativas_falhas)->toBe(0);
    expect($responsavel->bloqueado_ate)->toBeNull();
});

test('pode submeter solicitacao de rematricula com multiplos irmaos em lote RN-09', function () {
    $responsavel = Responsavel::create([
        'nome' => 'JOSE SILVA TESTE',
        'cpf' => '98765432100',
        'telefone_principal' => '(38) 99888-4444',
        'endereco_residencial' => 'Comunidade Aarão Reis',
        'bairro_comunidade' => 'ZONA RURAL',
        'zona' => 'RURAL',
    ]);

    $escola = Escola::firstOrCreate(['nome' => 'E.M. TESTE REMATRICULA'], ['rede' => 'MUNICIPAL']);
    $linha = Linha::firstOrCreate(['nome' => 'LINHA TESTE REMATRICULA'], ['tipo_itinerario' => 'RURAL']);

    $filho1 = Aluno::create([
        'responsavel_id' => $responsavel->id,
        'nome' => 'FILHO A',
        'data_nascimento' => '2015-08-01',
        'status' => 'ATIVO',
    ]);

    $filho2 = Aluno::create([
        'responsavel_id' => $responsavel->id,
        'nome' => 'FILHO B',
        'data_nascimento' => '2017-09-02',
        'status' => 'ATIVO',
    ]);

    $response = $this->postJson(route('rematricula.enviar'), [
        'responsavel_id' => $responsavel->id,
        'telefone_principal' => '(38) 99888-4444',
        'endereco_residencial' => 'Comunidade Aarão Reis, Casa 2',
        'bairro_comunidade' => 'ZONA RURAL',
        'observacoes' => 'Solicito mesma rota para ambos os filhos.',
        'filhos' => [
            [
                'aluno_id' => $filho1->id,
                'escola_id' => $escola->id,
                'linha_id' => $linha->id,
                'turno' => 'MANHA',
                'serie' => '5º Ano',
                'selecionado' => true,
            ],
            [
                'aluno_id' => $filho2->id,
                'escola_id' => $escola->id,
                'linha_id' => $linha->id,
                'turno' => 'MANHA',
                'serie' => '3º Ano',
                'selecionado' => true,
            ],
        ],
    ]);

    $response->assertStatus(200);
    $response->assertJsonStructure(['protocolo', 'data_solicitacao', 'total_filhos', 'itens']);
    $response->assertJsonPath('total_filhos', 2);

    $this->assertDatabaseHas('solicitacoes_rematricula', [
        'responsavel_id' => $responsavel->id,
        'status' => 'PENDENTE',
    ]);
    $this->assertDatabaseCount('solicitacao_rematricula_itens', 2);
});

test('impede envio de rematricula com aluno pertencente a outro responsavel', function () {
    $respAutenticado = Responsavel::create([
        'nome' => 'RESPONSAVEL LEGITIMO',
        'cpf' => '10120230344',
        'telefone_principal' => '(38) 99111-2222',
        'endereco_residencial' => 'Rua A',
        'bairro_comunidade' => 'Centro',
        'zona' => 'URBANA',
    ]);

    $outroResp = Responsavel::create([
        'nome' => 'OUTRO RESPONSAVEL',
        'cpf' => '50560670788',
        'telefone_principal' => '(38) 99333-4444',
        'endereco_residencial' => 'Rua B',
        'bairro_comunidade' => 'Centro',
        'zona' => 'URBANA',
    ]);

    $alunoAlheio = Aluno::create([
        'responsavel_id' => $outroResp->id,
        'nome' => 'ALUNO DE OUTRA FAMILIA',
        'data_nascimento' => '2015-05-05',
        'status' => 'ATIVO',
    ]);

    $escola = Escola::firstOrCreate(['nome' => 'E.M. TESTE VINCULO'], ['rede' => 'MUNICIPAL']);

    $response = $this->postJson(route('rematricula.enviar'), [
        'responsavel_id' => $respAutenticado->id,
        'telefone_principal' => '(38) 99111-2222',
        'endereco_residencial' => 'Rua A',
        'bairro_comunidade' => 'Centro',
        'filhos' => [
            [
                'aluno_id' => $alunoAlheio->id,
                'escola_id' => $escola->id,
                'linha_id' => null,
                'turno' => 'MANHA',
                'serie' => '4º Ano',
                'selecionado' => true,
            ],
        ],
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('filhos');
});
