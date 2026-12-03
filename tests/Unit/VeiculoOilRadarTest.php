<?php

use App\Models\ControleOleo;
use App\Models\Veiculo;

function buildVeiculoWithOil(?int $kmAtual, ?int $kmProximaTroca): Veiculo
{
    $veiculo = new Veiculo();
    $veiculo->setRawAttributes(['km_atual' => $kmAtual ?? 0], true);

    if ($kmProximaTroca !== null) {
        $controle = new ControleOleo();
        $controle->setRawAttributes(['km_proxima_troca' => $kmProximaTroca], true);
        $veiculo->setRelation('controleOleo', $controle);
    } else {
        $veiculo->setRelation('controleOleo', null);
    }

    return $veiculo;
}

test('retorna SEM_REGISTRO quando veiculo nao possui controle de oleo cadastrado (RN04)', function () {
    $veiculo = buildVeiculoWithOil(45000, null);

    expect($veiculo->status_oleo)->toBe('SEM_REGISTRO');
});

test('classifica como REGULAR quando saldo de quilometragem e estritamente maior que 500 km (RN04)', function () {
    $folgaAmpla = buildVeiculoWithOil(50000, 60000); // saldo = 10.000 km
    $limiteInferiorRegular = buildVeiculoWithOil(59499, 60000); // saldo = 501 km

    expect($folgaAmpla->status_oleo)->toBe('REGULAR');
    expect($limiteInferiorRegular->status_oleo)->toBe('REGULAR');
});

test('classifica como ATENCAO quando saldo esta entre 0 km e 500 km inclusive (RN04)', function () {
    $exatos500 = buildVeiculoWithOil(59500, 60000); // saldo = 500 km
    $intermediario = buildVeiculoWithOil(59820, 60000); // saldo = 180 km
    $saldoZero = buildVeiculoWithOil(60000, 60000); // saldo = 0 km

    expect($exatos500->status_oleo)->toBe('ATENCAO');
    expect($intermediario->status_oleo)->toBe('ATENCAO');
    expect($saldoZero->status_oleo)->toBe('ATENCAO');
});

test('classifica como VENCIDO quando hodometro atual ultrapassa a quilometragem prevista (RN04)', function () {
    $ultrapassou1Km = buildVeiculoWithOil(60001, 60000); // saldo = -1 km
    $muitoVencido = buildVeiculoWithOil(63250, 60000); // saldo = -3.250 km

    expect($ultrapassou1Km->status_oleo)->toBe('VENCIDO');
    expect($muitoVencido->status_oleo)->toBe('VENCIDO');
});
