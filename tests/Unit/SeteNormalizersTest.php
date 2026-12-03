<?php

use App\Actions\Report\GenerateSeteReportAction;
use App\Models\Aluno;
use App\Models\Escola;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\Responsavel;

test('normaliza dominios de Sexo, Cor, Grau de Parentesco e Turno segundo o padrao SETE', function () {
    expect(GenerateSeteReportAction::formatSexo('M'))->toBe('Masculino');
    expect(GenerateSeteReportAction::formatSexo('MASCULINO'))->toBe('Masculino');
    expect(GenerateSeteReportAction::formatSexo('F'))->toBe('Feminino');
    expect(GenerateSeteReportAction::formatSexo('FEMININO'))->toBe('Feminino');
    expect(GenerateSeteReportAction::formatSexo('OUTRO'))->toBe('Outro');
    expect(GenerateSeteReportAction::formatSexo(null))->toBe('Não Informado');

    expect(GenerateSeteReportAction::formatCor('BRANCA'))->toBe('Branca');
    expect(GenerateSeteReportAction::formatCor('PRETA'))->toBe('Preta');
    expect(GenerateSeteReportAction::formatCor('PARDA'))->toBe('Parda');
    expect(GenerateSeteReportAction::formatCor('AMARELA'))->toBe('Amarela');
    expect(GenerateSeteReportAction::formatCor('INDIGENA'))->toBe('Indígena');
    expect(GenerateSeteReportAction::formatCor('INDÍGENA'))->toBe('Indígena');
    expect(GenerateSeteReportAction::formatCor(''))->toBe('Não Declarada');

    expect(GenerateSeteReportAction::formatGrauParentesco('MAE'))->toBe('Pai, Mãe, Padrastro, ou Madrasta');
    expect(GenerateSeteReportAction::formatGrauParentesco('PAI'))->toBe('Pai, Mãe, Padrastro, ou Madrasta');
    expect(GenerateSeteReportAction::formatGrauParentesco('PADRASTO'))->toBe('Pai, Mãe, Padrastro, ou Madrasta');
    expect(GenerateSeteReportAction::formatGrauParentesco('AVO'))->toBe('Avô ou Avó');
    expect(GenerateSeteReportAction::formatGrauParentesco('IRMA'))->toBe('Irmão ou Irmã');
    expect(GenerateSeteReportAction::formatGrauParentesco('OUTRO_PARENTE'))->toBe('Outro Parente');

    expect(GenerateSeteReportAction::formatTurno('MANHA'))->toBe('Manhã');
    expect(GenerateSeteReportAction::formatTurno('TARDE'))->toBe('Tarde');
    expect(GenerateSeteReportAction::formatTurno('NOITE'))->toBe('Noite');
    expect(GenerateSeteReportAction::formatTurno('INTEGRAL'))->toBe('Integral');
});

test('normaliza Localizacao, Nivel de ensino e formato dd/mm/aaaa em formatRow sem depender de banco', function () {
    $responsavel = new Responsavel();
    $responsavel->setRawAttributes([
        'nome' => 'JOSEFINA SANTOS',
        'endereco_residencial' => 'Fazenda Barreiro',
        'bairro_comunidade' => 'Comunidade Prata',
        'zona' => 'RURAL',
    ], true);

    $aluno = new Aluno();
    $aluno->setRawAttributes([
        'id' => 50,
        'nome' => 'ANA CLARA SANTOS',
        'data_nascimento' => '2014-09-07',
        'sexo' => 'FEMININO',
        'cor_raca' => 'PARDA',
        'parentesco_responsavel' => 'AVO',
    ], true);
    $aluno->setRelation('responsavel', $responsavel);

    $escola = new Escola();
    $escola->setRawAttributes([
        'nome' => 'E.E. FERNANDO OTAVIO',
        'series_atendidas' => 'ENSINO MÉDIO',
    ], true);

    $linha = new Linha();
    $linha->setRawAttributes([
        'nome' => 'LINHA PRATA',
        'tipo_itinerario' => 'RURAL',
    ], true);

    $matricula = new MatriculaTransporte();
    $matricula->setRawAttributes([
        'id' => 100,
        'aluno_id' => 50,
        'turno' => 'MANHA',
        'serie' => '2º ANO EM',
    ], true);
    $matricula->setRelation('aluno', $aluno);
    $matricula->setRelation('escola', $escola);
    $matricula->setRelation('linha', $linha);

    $row = GenerateSeteReportAction::formatRow($matricula);

    expect($row['nome_aluno'])->toBe('ANA CLARA SANTOS');
    expect($row['data_nascimento'])->toBe('07/09/2014');
    expect($row['sexo'])->toBe('Feminino');
    expect($row['cor'])->toBe('Parda');
    expect($row['nome_responsavel'])->toBe('JOSEFINA SANTOS');
    expect($row['grau_parentesco'])->toBe('Avô ou Avó');
    expect($row['endereco_aluno'])->toBe('Fazenda Barreiro - Comunidade Prata');
    expect($row['localizacao_aluno'])->toBe('Rural');
    expect($row['nivel'])->toBe('Médio');
    expect($row['turno'])->toBe('Manhã');
});
