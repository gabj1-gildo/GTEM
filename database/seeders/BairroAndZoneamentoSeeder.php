<?php

namespace Database\Seeders;

use App\Models\BairroComunidade;
use App\Models\Escola;
use App\Models\Linha;
use Illuminate\Database\Seeder;

class BairroAndZoneamentoSeeder extends Seeder
{
    public function run(): void
    {
        $bairros = [
            // Bairros Urbanos
            ['nome' => 'CENTRO', 'zona' => 'URBANA'],
            ['nome' => 'BOM JESUS', 'zona' => 'URBANA'],
            ['nome' => 'SANTOS DUMONT', 'zona' => 'URBANA'],
            ['nome' => 'CIDADE JARDIM', 'zona' => 'URBANA'],
            ['nome' => 'APARECIDA', 'zona' => 'URBANA'],
            ['nome' => 'SAGRADA FAMÍLIA', 'zona' => 'URBANA'],
            ['nome' => 'INDUSTRIAL', 'zona' => 'URBANA'],
            ['nome' => 'SANTO ANTÔNIO', 'zona' => 'URBANA'],
            ['nome' => 'NOSSA SENHORA DE FÁTIMA', 'zona' => 'URBANA'],
            ['nome' => 'CINQUENTENÁRIO', 'zona' => 'URBANA'],
            ['nome' => 'COELI RIBAS', 'zona' => 'URBANA'],
            ['nome' => 'SÃO VICENTE', 'zona' => 'URBANA'],
            ['nome' => 'NOVA PIRAPORA', 'zona' => 'URBANA'],
            ['nome' => 'ELDORADO', 'zona' => 'URBANA'],

            // Comunidades Rurais
            ['nome' => 'CHÁCARAS MUNIZ', 'zona' => 'RURAL'],
            ['nome' => 'AARÃO REIS', 'zona' => 'RURAL'],
            ['nome' => 'PACO-PACO', 'zona' => 'RURAL'],
            ['nome' => 'PRATA', 'zona' => 'RURAL'],
            ['nome' => 'FLORESTA', 'zona' => 'RURAL'],
            ['nome' => 'PERNAMBUCO', 'zona' => 'RURAL'],
            ['nome' => 'ATLÂNTICA', 'zona' => 'RURAL'],
            ['nome' => 'FAZENDA PALMEIRAS', 'zona' => 'RURAL'],
            ['nome' => 'COMUNIDADE SÃO FRANCISCO', 'zona' => 'RURAL'],
            ['nome' => 'PROJETO', 'zona' => 'RURAL'],
        ];

        foreach ($bairros as $b) {
            BairroComunidade::firstOrCreate(['nome' => $b['nome']], ['zona' => $b['zona']]);
        }

        // 2. Atualiza escolas com turnos e séries específicas estruturadas
        $seriesFundamental = [
            '1º Ano', '2º Ano', '3º Ano', '4º Ano', '5º Ano',
            '6º Ano', '7º Ano', '8º Ano', '9º Ano',
        ];
        $seriesInfantil = ['1º Período', '2º Período'];
        $seriesMedio = ['1º Ano Médio', '2º Ano Médio', '3º Ano Médio'];

        $escolas = Escola::all();
        foreach ($escolas as $escola) {
            $turnos = ['MANHA', 'TARDE'];
            if (str_contains(strtoupper($escola->turnos_atendidos ?? ''), 'INTEGRAL') || str_contains(strtoupper($escola->series_atendidas ?? ''), 'INTEGRAL')) {
                $turnos[] = 'INTEGRAL';
            }

            $series = [];
            $texto = strtoupper($escola->series_atendidas ?? '');
            if (str_contains($texto, 'PERIODO') || str_contains($texto, 'PRE-ESCOLAR') || str_contains($texto, 'CEMEI')) {
                $series = array_merge($series, $seriesInfantil);
            }
            if (str_contains($texto, '1º') || str_contains($texto, '5º') || str_contains($texto, '6º') || str_contains($texto, '9º')) {
                $series = array_merge($series, $seriesFundamental);
            }
            if (str_contains($texto, 'MEDIO')) {
                $series = array_merge($series, $seriesMedio);
            }
            if (empty($series)) {
                $series = array_merge($seriesInfantil, $seriesFundamental);
            }

            $escola->update([
                'turnos_disponiveis' => array_values(array_unique($turnos)),
                'series_disponiveis' => array_values(array_unique($series)),
                'status' => 'ATIVA',
            ]);
        }

        // 3. Vincula Linhas aos Bairros e Turnos
        $linhasMapeamento = [
            'CHÁCARAS MUNIZ (MAT)' => [
                'bairros' => ['CHÁCARAS MUNIZ'],
                'turno' => 'MANHA',
            ],
            'CHÁCARAS MUNIZ (VESP)' => [
                'bairros' => ['CHÁCARAS MUNIZ'],
                'turno' => 'TARDE',
            ],
            'ARÃO REIS' => [
                'bairros' => ['AARÃO REIS'],
                'turno' => 'AMBOS',
            ],
            'PACO-PACO' => [
                'bairros' => ['PACO-PACO'],
                'turno' => 'AMBOS',
            ],
            'PRATA' => [
                'bairros' => ['PRATA'],
                'turno' => 'AMBOS',
            ],
            'PERNAMBUCO' => [
                'bairros' => ['PERNAMBUCO'],
                'turno' => 'AMBOS',
            ],
            'FLORESTA' => [
                'bairros' => ['FLORESTA'],
                'turno' => 'AMBOS',
            ],
            'SÃO VICENTE' => [
                'bairros' => ['SÃO VICENTE'],
                'turno' => 'AMBOS',
            ],
            'BOM JESUS' => [
                'bairros' => ['BOM JESUS', 'SANTOS DUMONT'],
                'turno' => 'AMBOS',
            ],
            'ATLÂNTICA' => [
                'bairros' => ['ATLÂNTICA'],
                'turno' => 'AMBOS',
            ],
            'PROJETO (TARDE)' => [
                'bairros' => ['PROJETO'],
                'turno' => 'TARDE',
            ],
        ];

        foreach ($linhasMapeamento as $nomeLinha => $cfg) {
            $linha = Linha::where('nome', 'like', "%{$nomeLinha}%")->first();
            if (!$linha) continue;

            foreach ($cfg['bairros'] as $bNome) {
                $b = BairroComunidade::where('nome', $bNome)->first();
                if ($b) {
                    \DB::table('linha_bairros')->updateOrInsert(
                        ['linha_id' => $linha->id, 'bairro_id' => $b->id, 'turno' => $cfg['turno']],
                        ['created_at' => now(), 'updated_at' => now()]
                    );
                }
            }

            // Vincula a todas as escolas atendidas
            foreach ($escolas as $esc) {
                \DB::table('linha_escolas')->updateOrInsert(
                    ['linha_id' => $linha->id, 'escola_id' => $esc->id],
                    ['created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }
}
