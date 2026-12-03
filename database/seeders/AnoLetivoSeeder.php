<?php

namespace Database\Seeders;

use App\Models\AnoLetivo;
use Illuminate\Database\Seeder;

class AnoLetivoSeeder extends Seeder
{
    public function run(): void
    {
        AnoLetivo::firstOrCreate(
            ['ano' => 2025],
            [
                'nome' => 'Ano Letivo 2025',
                'data_inicio' => '2025-02-03',
                'data_fim' => '2025-12-19',
                'dias_letivos' => 200,
                'ativo' => false,
                'permite_rematricula' => false,
                'status' => 'ENCERRADO',
            ]
        );

        AnoLetivo::firstOrCreate(
            ['ano' => 2026],
            [
                'nome' => 'Ano Letivo 2026',
                'data_inicio' => '2026-02-02',
                'data_fim' => '2026-12-18',
                'dias_letivos' => 200,
                'ativo' => true,
                'permite_rematricula' => true,
                'status' => 'ABERTO',
            ]
        );

        AnoLetivo::firstOrCreate(
            ['ano' => 2027],
            [
                'nome' => 'Ano Letivo 2027',
                'data_inicio' => '2027-02-01',
                'data_fim' => '2027-12-17',
                'dias_letivos' => 200,
                'ativo' => false,
                'permite_rematricula' => true,
                'status' => 'PLANEJAMENTO',
            ]
        );
    }
}
