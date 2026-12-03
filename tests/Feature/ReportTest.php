<?php

use App\Models\Aluno;
use App\Models\Escola;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\OrdemManutencao;
use App\Models\Responsavel;
use App\Models\User;
use App\Models\Veiculo;

beforeEach(function () {
    $this->user = User::factory()->create();

    $this->veiculo = Veiculo::create([
        'placa' => 'REL0001',
        'e_contas' => 'PATR-9988',
        'modelo' => 'VOLKSBUS 15.190',
        'marca' => 'VOLKSWAGEN',
        'ano_fabricacao' => 2022,
        'tipo' => 'ONIBUS',
        'capacidade_passageiros' => 44,
        'status' => 'OPERACIONAL',
    ]);

    $this->linha = Linha::create([
        'nome' => 'ROTA RURAL 01',
        'tipo_itinerario' => 'RURAL',
        'km_estimada' => 85.5,
        'veiculo_id' => $this->veiculo->id,
    ]);

    $this->escola = Escola::create([
        'codigo_inep' => '31999999',
        'nome' => 'ESCOLA POLO RURAL',
        'series_atendidas' => 'ENSINO FUNDAMENTAL',
        'rede' => 'MUNICIPAL',
    ]);

    $this->responsavel = Responsavel::create([
        'nome' => 'MARIA SILVA',
        'cpf' => '88877766655',
        'telefone_principal' => '(38) 99999-0000',
        'endereco_residencial' => 'Fazenda Boa Vista',
        'bairro_comunidade' => 'Zona Rural',
        'zona' => 'RURAL',
    ]);

    $this->aluno = Aluno::create([
        'responsavel_id' => $this->responsavel->id,
        'nome' => 'PEDRO SILVA',
        'data_nascimento' => '2016-04-12',
    ]);

    MatriculaTransporte::create([
        'aluno_id' => $this->aluno->id,
        'linha_id' => $this->linha->id,
        'escola_id' => $this->escola->id,
        'ano_letivo' => 2026,
        'turno' => 'MANHA',
        'serie' => '6º ANO ENSINO FUNDAMENTAL',
        'status_vaga' => 'ATIVA',
        'numero_termo_anual' => 'TRM-2026-0001',
        'data_inicio' => now(),
    ]);

    OrdemManutencao::create([
        'veiculo_id' => $this->veiculo->id,
        'numero_ordem' => 'OS-REL-100',
        'data_servico' => '2026-02-15',
        'tipo_manutencao' => 'PREVENTIVA',
        'oficina_fornecedor' => 'MECANICA CENTRAL',
        'servico_executado' => 'Troca de óleo e filtros',
        'valor_pecas' => 400.00,
        'valor_servicos' => 200.00,
        'valor_total' => 600.00,
    ]);
});

test('pode acessar pagina de relatorios autenticado', function () {
    $response = $this->actingAs($this->user)->get(route('relatorios.index'));
    $response->assertStatus(200);
});

test('gera relatorio do censo FUNDEB com calculos corretos', function () {
    $action = app(\App\Actions\Report\GenerateFundebCensusReportAction::class);
    $data = $action->execute(2026);

    expect($data['kpis']['total_alunos'])->toBe(1);
    expect($data['kpis']['rural_count'])->toBe(1);
    expect($data['kpis']['municipal_count'])->toBe(1);
    expect($data['kpis']['fundamental_count'])->toBe(1);
    expect($data['kpis']['custo_total_acumulado'])->toBe(600.0);
    expect($data['kpis']['custo_per_capita'])->toBe(600.0);
});

test('gera prestacao de contas TCE-MG agrupada por patrimonio municipal', function () {
    $action = app(\App\Actions\Report\GenerateTceMaintenanceReportAction::class);
    $request = new \Illuminate\Http\Request();
    $data = $action->execute($request);

    expect($data['kpis']['total_investido'])->toBe(600.0);
    expect($data['kpis']['total_pecas'])->toBe(400.0);
    expect($data['kpis']['total_servicos'])->toBe(200.0);
    expect($data['kpis']['total_ordens'])->toBe(1);

    expect($data['por_veiculo'])->toHaveCount(1);
    expect($data['por_veiculo'][0]['placa'])->toBe('REL0001');
    expect($data['por_veiculo'][0]['e_contas'])->toBe('PATR-9988');
});

test('gera relatorio padrao SETE e pode exportar planilha XLSX correspondente', function () {
    $action = app(\App\Actions\Report\GenerateSeteReportAction::class);
    $data = $action->execute(new \Illuminate\Http\Request(), 2026);

    expect($data['kpis']['total_alunos'])->toBe(1);
    expect($data['registros'][0]['nome_aluno'])->toBe('PEDRO SILVA');
    expect($data['registros'][0]['localizacao_aluno'])->toBe('Rural');
    expect($data['registros'][0]['nivel'])->toBe('Fundamental');

    $response = $this->actingAs($this->user)->get(route('relatorios.export-xlsx', ['tipo' => 'sete', 'ano_letivo' => 2026]));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('pode exportar planilha XLSX do censo FUNDEB', function () {
    $response = $this->actingAs($this->user)->get(route('relatorios.export-xlsx', ['tipo' => 'fundeb']));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('pode exportar planilha XLSX da prestacao de contas TCE-MG', function () {
    $response = $this->actingAs($this->user)->get(route('relatorios.export-xlsx', ['tipo' => 'tce']));

    $response->assertStatus(200);
    $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});

test('gestor de frota acessa apenas a aba de custos e manutencao sem expor dados de alunos', function () {
    $gestorFrota = User::factory()->create(['role' => 'gestor_frota']);

    $response = $this->actingAs($gestorFrota)->get(route('relatorios.index', ['tab' => 'sete']));

    $response->assertStatus(200);
    $response->assertInertia(fn (\Inertia\Testing\AssertableInertia $page) => $page
        ->component('Reports/Index')
        ->where('activeTab', 'manutencoes')
        ->where('allowedTabs', ['manutencoes'])
        ->where('sete', null)
        ->where('atendimento', null)
        ->where('manutencoes.kpis.total_ordens', 1)
    );
});

test('gestor de frota pode exportar planilha de custos e manutencao mas recebe 403 em relatorios escolares', function () {
    $gestorFrota = User::factory()->create(['role' => 'gestor_frota']);

    $okManutencoes = $this->actingAs($gestorFrota)->get(route('relatorios.export-xlsx', ['tipo' => 'manutencoes']));
    $okManutencoes->assertStatus(200);
    $okManutencoes->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $okPadrao = $this->actingAs($gestorFrota)->get(route('relatorios.export-xlsx'));
    $okPadrao->assertStatus(200);

    $this->actingAs($gestorFrota)
        ->get(route('relatorios.export-xlsx', ['tipo' => 'sete']))
        ->assertStatus(403);

    $this->actingAs($gestorFrota)
        ->get(route('relatorios.export-xlsx', ['tipo' => 'atendimento']))
        ->assertStatus(403);

    $this->actingAs($gestorFrota)
        ->get(route('relatorios.export-csv', ['tipo' => 'fundeb']))
        ->assertStatus(403);
});

test('exportacao SETE xlsx gera arquivo OpenXML valido com os 10 cabecalhos A ate J e dominios normalizados', function () {
    // Atualiza o primeiro aluno (PEDRO SILVA) com todos os campos do domínio SETE
    $this->aluno->update([
        'sexo' => 'M',
        'cor_raca' => 'PARDA',
        'parentesco_responsavel' => 'MAE',
        'endereco' => 'Fazenda Boa Vista',
        'numero' => 'S/N',
        'bairro' => 'Comunidade Rural',
    ]);

    // Cria um segundo aluno urbano / ensino médio / avó para validar múltiplos domínios normalizados na planilha
    $respUrbano = Responsavel::create([
        'nome' => 'HELENA COSTA',
        'cpf' => '39053344705',
        'telefone_principal' => '(38) 98888-7777',
        'endereco_residencial' => 'Av. São Francisco',
        'bairro_comunidade' => 'Centro',
        'zona' => 'URBANA',
    ]);

    $escolaMedia = Escola::create([
        'codigo_inep' => '31888888',
        'nome' => 'E.E. ENSINO MEDIO PIRAPORA',
        'series_atendidas' => 'ENSINO MÉDIO',
        'rede' => 'ESTADUAL',
    ]);

    $alunaUrbana = Aluno::create([
        'responsavel_id' => $respUrbano->id,
        'nome' => 'ALICE COSTA',
        'data_nascimento' => '2009-08-05',
        'sexo' => 'FEMININO',
        'cor_raca' => 'INDIGENA',
        'parentesco_responsavel' => 'AVO',
        'endereco' => 'Av. São Francisco',
        'numero' => '120',
        'bairro' => 'Centro',
    ]);

    MatriculaTransporte::create([
        'aluno_id' => $alunaUrbana->id,
        'linha_id' => $this->linha->id,
        'escola_id' => $escolaMedia->id,
        'ano_letivo' => 2026,
        'turno' => 'INTEGRAL',
        'serie' => '2º ANO ENSINO MÉDIO',
        'status_vaga' => 'ATIVA',
        'numero_termo_anual' => 'TRM-2026-0002',
        'data_inicio' => now(),
    ]);

    $response = $this->actingAs($this->user)->get(route('relatorios.export-xlsx', [
        'tipo' => 'sete',
        'ano_letivo' => 2026,
    ]));

    $response->assertStatus(200);
    $binaryContent = $response->streamedContent();
    expect($binaryContent)->not->toBeEmpty();

    $tmpFile = tempnam(sys_get_temp_dir(), 'sete_test_') . '.xlsx';
    file_put_contents($tmpFile, $binaryContent);

    try {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpFile);
        $sheet = $spreadsheet->getActiveSheet();

        // 1. Validação literal dos 10 cabeçalhos das colunas A até J
        $expectedHeaders = [
            'A1' => 'Nome do Aluno',
            'B1' => 'Data de Nascimento',
            'C1' => 'Sexo',
            'D1' => 'Cor',
            'E1' => 'Nome Responsável',
            'F1' => 'Grau de Parentesco',
            'G1' => 'Endereço Aluno',
            'H1' => 'Localização do Aluno',
            'I1' => 'Nível',
            'J1' => 'Turno',
        ];

        foreach ($expectedHeaders as $cell => $expectedTitle) {
            expect($sheet->getCell($cell)->getValue())->toBe($expectedTitle);
        }
        expect($sheet->getCell('K1')->getValue())->toBeNull();

        // 2. Ordenação alfabética: linha 2 = ALICE COSTA, linha 3 = PEDRO SILVA
        expect($sheet->getCell('A2')->getValue())->toBe('ALICE COSTA');
        expect($sheet->getCell('B2')->getValue())->toBe('05/08/2009');
        expect($sheet->getCell('C2')->getValue())->toBe('Feminino');
        expect($sheet->getCell('D2')->getValue())->toBe('Indígena');
        expect($sheet->getCell('E2')->getValue())->toBe('HELENA COSTA');
        expect($sheet->getCell('F2')->getValue())->toBe('Avô ou Avó');
        expect($sheet->getCell('H2')->getValue())->toBe('Urbana');
        expect($sheet->getCell('I2')->getValue())->toBe('Médio');
        expect($sheet->getCell('J2')->getValue())->toBe('Integral');

        expect($sheet->getCell('A3')->getValue())->toBe('PEDRO SILVA');
        expect($sheet->getCell('B3')->getValue())->toBe('12/04/2016');
        expect($sheet->getCell('C3')->getValue())->toBe('Masculino');
        expect($sheet->getCell('D3')->getValue())->toBe('Parda');
        expect($sheet->getCell('E3')->getValue())->toBe('MARIA SILVA');
        expect($sheet->getCell('F3')->getValue())->toBe('Pai, Mãe, Padrastro, ou Madrasta');
        expect($sheet->getCell('H3')->getValue())->toBe('Rural');
        expect($sheet->getCell('I3')->getValue())->toBe('Fundamental');
        expect($sheet->getCell('J3')->getValue())->toBe('Manhã');

        $spreadsheet->disconnectWorksheets();
    } finally {
        if (file_exists($tmpFile)) {
            @unlink($tmpFile);
        }
    }
});

test('motorista e monitor permanecem sem acesso ao modulo de relatorios', function () {
    $motorista = User::factory()->create(['role' => 'motorista']);
    $monitor = User::factory()->create(['role' => 'monitor']);

    $this->actingAs($motorista)->get(route('relatorios.index'))->assertStatus(403);
    $this->actingAs($motorista)->get(route('relatorios.export-xlsx', ['tipo' => 'manutencoes']))->assertStatus(403);

    $this->actingAs($monitor)->get(route('relatorios.index'))->assertStatus(403);
    $this->actingAs($monitor)->get(route('relatorios.export-xlsx', ['tipo' => 'manutencoes']))->assertStatus(403);
});
