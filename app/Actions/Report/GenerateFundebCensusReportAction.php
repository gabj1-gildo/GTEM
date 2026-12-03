<?php

namespace App\Actions\Report;

use App\Models\Escola;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\OrdemManutencao;

class GenerateFundebCensusReportAction
{
    public function execute(int $anoLetivo = 2026): array
    {
        $matriculas = MatriculaTransporte::with(['aluno.responsavel', 'escola', 'linha.veiculo'])
            ->where('ano_letivo', $anoLetivo)
            ->where('status_vaga', 'ATIVA')
            ->get();

        $totalAlunos = $matriculas->count();

        // 1. Distribuição Zona Rural vs Urbana
        $ruralCount = $matriculas->filter(function ($m) {
            return ($m->aluno->responsavel->zona ?? '') === 'RURAL' || ($m->linha->tipo_itinerario ?? '') === 'RURAL';
        })->count();
        $urbanoCount = $totalAlunos - $ruralCount;

        // 2. Distribuição por Rede de Ensino (Municipal vs Estadual)
        $municipalCount = $matriculas->where('escola.rede', 'MUNICIPAL')->count();
        $estadualCount = $matriculas->where('escola.rede', 'ESTADUAL')->count();
        $outrasRedesCount = $totalAlunos - ($municipalCount + $estadualCount);

        // 3. Distribuição por Etapa de Ensino (Fundamentada em serie / series_atendidas)
        $infantilCount = 0;
        $medioCount = 0;
        $fundamentalCount = 0;

        foreach ($matriculas as $m) {
            $desc = mb_strtoupper(($m->serie ?? '').' '.($m->escola->series_atendidas ?? ''), 'UTF-8');
            if (str_contains($desc, 'INFANTIL') || str_contains($desc, 'CRECHE') || str_contains($desc, 'PRÉ')) {
                $infantilCount++;
            } elseif (str_contains($desc, 'MÉDIO') || str_contains($desc, 'MEDIO')) {
                $medioCount++;
            } else {
                $fundamentalCount++;
            }
        }

        // 4. Quilometragem total diária percorrida nas rotas
        $linhasAtivas = Linha::with('veiculo')->get();
        $totalKmDiario = (float) $linhasAtivas->sum('km_estimada');

        // 5. Custo total e Per Capita (RN-08)
        $totalGastoManutencoes = (float) OrdemManutencao::sum('valor_total');
        $custoPerCapita = $totalAlunos > 0 ? round($totalGastoManutencoes / $totalAlunos, 2) : 0;

        // 6. Demonstrativo Analítico por Linha / Rota
        $demonstrativoLinhas = $linhasAtivas->map(function ($linha) use ($anoLetivo) {
            $alunosLinha = MatriculaTransporte::where('linha_id', $linha->id)
                ->where('ano_letivo', $anoLetivo)
                ->where('status_vaga', 'ATIVA')
                ->count();

            $capacidade = $linha->capacidade ?: ($linha->veiculo->capacidade_passageiros ?? 40);
            $taxaOcupacao = $capacidade > 0 ? round(($alunosLinha / $capacidade) * 100, 1) : 0;

            return [
                'id' => $linha->id,
                'codigo' => $linha->codigo_linha ?? 'L-'.str_pad((string)$linha->id, 2, '0', STR_PAD_LEFT),
                'nome' => $linha->nome,
                'tipo' => $linha->tipo_itinerario ?? 'RURAL',
                'veiculo_placa' => $linha->veiculo->placa ?? 'N/D',
                'km_estimada' => (float) ($linha->km_estimada ?? 0),
                'total_alunos' => $alunosLinha,
                'capacidade' => $capacidade,
                'taxa_ocupacao' => $taxaOcupacao,
            ];
        });

        // 7. Demonstrativo por Escola Polo Atendida
        $demonstrativoEscolas = Escola::withCount(['matriculasTransporte' => function ($q) use ($anoLetivo) {
            $q->where('ano_letivo', $anoLetivo)->where('status_vaga', 'ATIVA');
        }])
        ->orderBy('matriculas_transporte_count', 'desc')
        ->get()
        ->map(function ($esc) {
            return [
                'id' => $esc->id,
                'nome' => $esc->nome,
                'rede' => $esc->rede,
                'polo_regiao' => $esc->polo_regiao ?? 'SEDE',
                'total_alunos' => $esc->matriculas_transporte_count,
            ];
        });

        return [
            'ano_letivo' => $anoLetivo,
            'kpis' => [
                'total_alunos' => $totalAlunos,
                'rural_count' => $ruralCount,
                'rural_percent' => $totalAlunos > 0 ? round(($ruralCount / $totalAlunos) * 100, 1) : 0,
                'urbano_count' => $urbanoCount,
                'municipal_count' => $municipalCount,
                'estadual_count' => $estadualCount,
                'fundamental_count' => $fundamentalCount,
                'infantil_count' => $infantilCount,
                'medio_count' => $medioCount,
                'total_km_diario' => $totalKmDiario,
                'custo_total_acumulado' => $totalGastoManutencoes,
                'custo_per_capita' => $custoPerCapita,
            ],
            'linhas' => $demonstrativoLinhas,
            'escolas' => $demonstrativoEscolas,
        ];
    }
}
