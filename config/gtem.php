<?php

return [
    /*
    |--------------------------------------------------------------------------
    | URL Base do Sistema GTEM
    |--------------------------------------------------------------------------
    */
    'base_url' => env('APP_URL', 'http://localhost:8000'),

    /*
    |--------------------------------------------------------------------------
    | Dados Institucionais do Transporte Escolar Municipal
    |--------------------------------------------------------------------------
    |
    | Informações de contato, endereço e órgãos parceiros (SEMED / IFNMG),
    | parametrizados através do arquivo de ambiente (.env).
    |
    */
    'orgao' => env('SEMED_ORGAO', 'Prefeitura Municipal de Pirapora'),
    'secretaria' => env('SEMED_SECRETARIA', 'Secretaria Municipal de Educação (SEMED)'),
    'telefone' => env('SEMED_TELEFONE', '(38) 3749-6000'),
    'endereco' => env('SEMED_ENDERECO', 'Rua Antônio Nascimento, 274 - Centro, Pirapora - MG, CEP 39270-000'),
    'email' => env('SEMED_EMAIL', 'transporte.semed@pirapora.mg.gov.br'),
    'horario' => env('SEMED_HORARIO_ATENDIMENTO', '08:00 às 17:00'),
    'parceiro_ensino' => env('SEMED_PARCEIRO_ENSINO', 'IFNMG - Campus Pirapora'),

    /*
    |--------------------------------------------------------------------------
    | Autenticação em Dois Fatores (2FA) & Dispositivo Confiável
    |--------------------------------------------------------------------------
    */
    'two_factor_required_roles' => array_values(array_filter(array_map(
        static fn (string $role): string => strtolower(trim($role)),
        explode(',', (string) env('GTEM_2FA_REQUIRED_ROLES', 'admin,atendente,gestor_frota,motorista,monitor'))
    ))),

    'two_factor_trusted_device_days' => (int) env('GTEM_2FA_TRUSTED_DAYS', 30),

    'two_factor_trusted_cookie' => 'gtem_trusted_device',
];
