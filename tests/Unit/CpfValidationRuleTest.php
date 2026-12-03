<?php

use App\Rules\CpfValidationRule;

function validateCpfValue(mixed $value): ?string
{
    $rule = new CpfValidationRule();
    $error = null;

    $rule->validate('cpf', $value, function (string $message) use (&$error): void {
        $error = $message;
    });

    return $error;
}

test('aceita CPFs matematicamente validos com e sem pontuacao (RN10)', function (string $cpf) {
    expect(validateCpfValue($cpf))->toBeNull();
})->with([
    'formatado padrao' => ['529.982.247-25'],
    'somente digitos' => ['52998224725'],
    'digito verificador zero' => ['390.533.447-05'],
    'outro cpf valido sem mascara' => ['11144477735'],
]);

test('ignora valores vazios quando o campo nao e obrigatorio', function () {
    expect(validateCpfValue(null))->toBeNull();
    expect(validateCpfValue(''))->toBeNull();
});

test('rejeita sequencias de 11 digitos repetidos (RN10)', function (string $sequencia) {
    expect(validateCpfValue($sequencia))->toBe('O CPF informado é inválido.');
})->with([
    '000.000.000-00',
    '11111111111',
    '222.222.222-22',
    '55555555555',
    '999.999.999-99',
]);

test('rejeita CPFs com primeiro ou segundo digito verificador incorreto (RN10)', function (string $cpfInvalido) {
    expect(validateCpfValue($cpfInvalido))->toBe('O CPF informado é inválido.');
})->with([
    'primeiro DV alterado' => ['529.982.247-35'],
    'segundo DV alterado' => ['529.982.247-26'],
    'ambos DVs alterados' => ['11144477799'],
]);

test('rejeita entradas com quantidade incorreta de digitos (RN10)', function (string $entrada) {
    expect(validateCpfValue($entrada))->toContain('11 dígitos');
})->with([
    'curto com 10 digitos' => ['5299822472'],
    'longo com 12 digitos' => ['529982247250'],
    'apenas letras' => ['abcdefghijk'],
]);
