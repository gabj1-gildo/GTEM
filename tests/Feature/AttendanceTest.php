<?php

use App\Models\Aluno;
use App\Models\Escola;
use App\Models\FilaEspera;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\RegistroFrequencia;
use App\Models\Responsavel;
use App\Models\User;
use Carbon\Carbon;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->escola = Escola::firstOrCreate(['nome' => 'E.M. TESTE FREQUENCIA'], ['rede' => 'MUNICIPAL']);
    $this->linha = Linha::firstOrCreate(['nome' => 'ROTA TESTE FREQUENCIA'], ['tipo_itinerario' => 'RURAL']);
    $this->responsavel = Responsavel::firstOrCreate(
        ['nome' => 'RESPONSAVEL TESTE FREQUENCIA'],
        [
            'telefone_principal' => '(38) 99999-5555',
            'endereco_residencial' => 'Zona Rural',
            'bairro_comunidade' => 'RURAL',
            'zona' => 'RURAL',
        ]
    );
});

test('pode carregar a tela de chamada de frequencia', function () {
    $response = $this->actingAs($this->user)->get(route('frequencia.index'));
    $response->assertStatus(200);
});

test('registra presenca diaria com sucesso', function () {
    $aluno = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'ALUNO PRESENCA TESTE',
        'data_nascimento' => '2015-01-01',
        'status' => 'ATIVO',
    ]);

    $matricula = MatriculaTransporte::create([
        'aluno_id' => $aluno->id,
        'linha_id' => $this->linha->id,
        'escola_id' => $this->escola->id,
        'ano_letivo' => 2026,
        'numero_termo_anual' => '101/2026',
        'turno' => 'MANHA',
        'status_vaga' => 'ATIVA',
        'data_inicio' => now(),
    ]);

    $response = $this->actingAs($this->user)->post(route('frequencia.store'), [
        'data' => Carbon::today()->toDateString(),
        'linha_id' => $this->linha->id,
        'presencas' => [
            [
                'matricula_id' => $matricula->id,
                'presente' => true,
                'justificativa' => null,
            ],
        ],
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('registros_frequencia', [
        'matricula_transporte_id' => $matricula->id,
        'presente' => true,
    ]);
});

test('cancela vaga por evasao e promove candidato da fila apos 15 faltas consecutivas RN-03', function () {
    // Aluno com vaga ativa
    $alunoFaltoso = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'ALUNO PRESTES A EVADIR',
        'data_nascimento' => '2014-03-15',
        'status' => 'ATIVO',
    ]);

    $matFaltosa = MatriculaTransporte::create([
        'aluno_id' => $alunoFaltoso->id,
        'linha_id' => $this->linha->id,
        'escola_id' => $this->escola->id,
        'ano_letivo' => 2026,
        'numero_termo_anual' => '888/2026',
        'turno' => 'MANHA',
        'status_vaga' => 'ATIVA',
        'data_inicio' => now()->subDays(30),
    ]);

    // Cria 14 faltas anteriores
    for ($i = 14; $i >= 1; $i--) {
        RegistroFrequencia::create([
            'matricula_transporte_id' => $matFaltosa->id,
            'data' => Carbon::today()->subDays($i)->toDateString(),
            'presente' => false,
            'justificativa' => null,
        ]);
    }

    // Candidato aguardando na fila
    $alunoFila = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'ALUNO NA FILA ESPERANDO',
        'data_nascimento' => '2015-06-20',
        'status' => 'EM_ESPERA',
    ]);

    $itemFila = FilaEspera::create([
        'aluno_id' => $alunoFila->id,
        'linha_id' => $this->linha->id,
        'escola_id' => $this->escola->id,
        'turno' => 'MANHA',
        'posicao' => 1,
        'status' => 'AGUARDANDO',
    ]);

    // Registra a 15ª falta hoje
    $response = $this->actingAs($this->user)->post(route('frequencia.store'), [
        'data' => Carbon::today()->toDateString(),
        'linha_id' => $this->linha->id,
        'presencas' => [
            [
                'matricula_id' => $matFaltosa->id,
                'presente' => false,
                'justificativa' => null,
            ],
        ],
    ]);

    $response->assertRedirect();

    // 1. Matrícula antiga deve estar cancelada e aluno com status cancelado
    $matFaltosa->refresh();
    $alunoFaltoso->refresh();
    expect($matFaltosa->status_vaga)->toBe('CANCELADA');
    expect($alunoFaltoso->status)->toBe('CANCELADO_15_FALTAS');

    // 2. Aluno da fila de espera foi promovido para ATIVO
    $alunoFila->refresh();
    $itemFila->refresh();
    expect($alunoFila->status)->toBe('ATIVO');
    expect($itemFila->status)->toBe('ATENDIDO');

    // 3. Nova matrícula ativa criada para o candidato da fila
    $this->assertDatabaseHas('matriculas_transporte', [
        'aluno_id' => $alunoFila->id,
        'linha_id' => $this->linha->id,
        'status_vaga' => 'ATIVA',
    ]);
});

test('retorna metricas de frequencia historico e dados para pesquisa de alunos linhas e escolas', function () {
    $aluno = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'ALUNO PESQUISA FREQUENCIA',
        'data_nascimento' => '2015-05-10',
        'status' => 'ATIVO',
    ]);

    $matricula = MatriculaTransporte::create([
        'aluno_id' => $aluno->id,
        'linha_id' => $this->linha->id,
        'escola_id' => $this->escola->id,
        'ano_letivo' => 2026,
        'numero_termo_anual' => '999/2026',
        'turno' => 'MANHA',
        'status_vaga' => 'ATIVA',
        'data_inicio' => now()->subDays(10),
    ]);

    // Registra 3 presenças e 1 falta
    RegistroFrequencia::create([
        'matricula_transporte_id' => $matricula->id,
        'data' => Carbon::today()->subDays(4)->toDateString(),
        'presente' => true,
    ]);
    RegistroFrequencia::create([
        'matricula_transporte_id' => $matricula->id,
        'data' => Carbon::today()->subDays(3)->toDateString(),
        'presente' => true,
    ]);
    RegistroFrequencia::create([
        'matricula_transporte_id' => $matricula->id,
        'data' => Carbon::today()->subDays(2)->toDateString(),
        'presente' => true,
    ]);
    RegistroFrequencia::create([
        'matricula_transporte_id' => $matricula->id,
        'data' => Carbon::today()->subDays(1)->toDateString(),
        'presente' => false,
        'justificativa' => 'Consulta médica',
    ]);

    $response = $this->actingAs($this->user)->get(route('frequencia.index', [
        'data' => Carbon::today()->toDateString(),
        'linha_id' => $this->linha->id,
        'iniciar' => 1,
    ]));

    $response->assertStatus(200);

    // Valida propriedades enviadas para o Inertia
    $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->component('Attendance/Index')
        ->has('passageiros')
        ->has('alunos_consulta')
        ->has('escolas_todas')
        ->has('escolas_linha')
        ->where('passageiros.0.aluno_nome', 'ALUNO PESQUISA FREQUENCIA')
        ->where('passageiros.0.total_presencas', 3)
        ->where('passageiros.0.total_faltas', 1)
        ->where('passageiros.0.taxa_assiduidade', 75)
        ->has('passageiros.0.historico', 4)
    );
});

