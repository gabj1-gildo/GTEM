<?php

use App\Http\Requests\Driver\StoreDriverRequest;
use App\Models\Motorista;
use Carbon\Carbon;

afterEach(function () {
    Carbon::setTestNow();
});

function buildMotoristaInMemory(array $attrs): Motorista
{
    $motorista = new Motorista();
    $motorista->setRawAttributes(array_merge([
        'nome' => 'CONDUTOR TESTE',
        'categoria_cnh' => 'AD',
        'status' => 'ATIVO',
        'validade_cnh' => '2026-12-31',
        'validade_curso_transporte_escolar' => '2026-12-31',
    ], $attrs), true);

    return $motorista;
}

test('classifica validade da CNH nos estagios VENCIDA, CRITICO, ALERTA e REGULAR (RN05)', function () {
    Carbon::setTestNow(Carbon::create(2026, 6, 1, 10, 30, 0));

    $vencidaOntem = buildMotoristaInMemory(['validade_cnh' => '2026-05-31']);
    $venceHoje = buildMotoristaInMemory(['validade_cnh' => '2026-06-01']);
    $critica30Dias = buildMotoristaInMemory(['validade_cnh' => '2026-07-01']);
    $alerta31Dias = buildMotoristaInMemory(['validade_cnh' => '2026-07-02']);
    $alerta60Dias = buildMotoristaInMemory(['validade_cnh' => '2026-07-31']);
    $regular61Dias = buildMotoristaInMemory(['validade_cnh' => '2026-08-01']);

    expect($vencidaOntem->status_cnh)->toBe('VENCIDA');
    expect($venceHoje->status_cnh)->toBe('CRITICO');
    expect($critica30Dias->status_cnh)->toBe('CRITICO');
    expect($alerta31Dias->status_cnh)->toBe('ALERTA');
    expect($alerta60Dias->status_cnh)->toBe('ALERTA');
    expect($regular61Dias->status_cnh)->toBe('REGULAR');
});

test('classifica curso obrigatorio de transporte escolar nos estagios PENDENTE, VENCIDO, CRITICO, ALERTA e REGULAR (RN05)', function () {
    Carbon::setTestNow(Carbon::create(2026, 6, 1, 8, 0, 0));

    $pendente = buildMotoristaInMemory(['validade_curso_transporte_escolar' => null]);
    $vencido = buildMotoristaInMemory(['validade_curso_transporte_escolar' => '2026-05-15']);
    $critico = buildMotoristaInMemory(['validade_curso_transporte_escolar' => '2026-06-20']);
    $alerta = buildMotoristaInMemory(['validade_curso_transporte_escolar' => '2026-07-15']);
    $regular = buildMotoristaInMemory(['validade_curso_transporte_escolar' => '2026-10-10']);

    expect($pendente->status_curso_transporte_escolar)->toBe('PENDENTE');
    expect($vencido->status_curso_transporte_escolar)->toBe('VENCIDO');
    expect($critico->status_curso_transporte_escolar)->toBe('CRITICO');
    expect($alerta->status_curso_transporte_escolar)->toBe('ALERTA');
    expect($regular->status_curso_transporte_escolar)->toBe('REGULAR');
});

test('aceita exclusivamente categorias D, AD e AE para transporte escolar (RN05)', function () {
    foreach (['D', 'AD', 'AE'] as $valida) {
        expect(buildMotoristaInMemory(['categoria_cnh' => $valida])->hasCategoriaEscolarValida())->toBeTrue();
    }

    foreach (['A', 'B', 'AB', 'C', 'ACC', ''] as $invalida) {
        expect(buildMotoristaInMemory(['categoria_cnh' => $invalida])->hasCategoriaEscolarValida())->toBeFalse();
    }

    $rules = (new StoreDriverRequest())->rules();
    expect($rules['categoria_cnh'])->toContain('in:D,AD,AE');
});

test('avalia aptidao integral do condutor para alocacao em escala na data de referencia (RN05)', function () {
    $dataEscala = Carbon::create(2026, 8, 10);

    $apto = buildMotoristaInMemory([
        'status' => 'ATIVO',
        'categoria_cnh' => 'D',
        'validade_cnh' => '2026-08-10',
        'validade_curso_transporte_escolar' => '2026-12-01',
    ]);

    $cnhVencida = buildMotoristaInMemory([
        'validade_cnh' => '2026-08-09',
    ]);

    $cursoVencido = buildMotoristaInMemory([
        'validade_cnh' => '2027-01-01',
        'validade_curso_transporte_escolar' => '2026-08-09',
    ]);

    $emFerias = buildMotoristaInMemory([
        'status' => 'FERIAS',
        'validade_cnh' => '2027-01-01',
    ]);

    expect($apto->isAptoParaEscala($dataEscala))->toBeTrue();
    expect($cnhVencida->isAptoParaEscala($dataEscala))->toBeFalse();
    expect($cursoVencido->isAptoParaEscala($dataEscala))->toBeFalse();
    expect($emFerias->isAptoParaEscala($dataEscala))->toBeFalse();
});
