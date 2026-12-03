<?php

namespace App\Actions\Escala;

use App\Models\Escala;
use App\Models\Linha;
use App\Models\Monitor;
use App\Models\Motorista;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ListEscalaPlanningAction
{
    public function execute(Request $request): array
    {
        $ano = (int) ($request->input('ano') ?: Carbon::now()->year);
        $mes = (int) ($request->input('mes') ?: Carbon::now()->month);
        $linhaFiltro = $request->input('linha_id');
        $user = $request->user();
        $linkedLinhaIds = $user?->getLinkedLinhaIds();

        $inicioMes = Carbon::create($ano, $mes, 1)->startOfDay();
        $fimMes = $inicioMes->copy()->endOfMonth()->startOfDay();
        $diasNoMes = $inicioMes->daysInMonth;

        // Monta lista de dias do mês
        $diasDoMes = [];
        $diasSemanaNomes = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

        for ($d = 1; $d <= $diasNoMes; $d++) {
            $dataCarbon = Carbon::create($ano, $mes, $d);
            $diasDoMes[] = [
                'dia' => $d,
                'data' => $dataCarbon->format('Y-m-d'),
                'dia_semana' => $diasSemanaNomes[$dataCarbon->dayOfWeek],
                'is_fim_semana' => $dataCarbon->isWeekend(),
                'is_hoje' => $dataCarbon->isToday(),
            ];
        }

        // Carrega linhas ativas
        $queryLinhas = Linha::with([
            'veiculo:id,placa,modelo',
            'motoristaTitular:id,nome,categoria_cnh',
            'monitorTitular:id,nome',
        ])->orderBy('nome');

        // Escopo por perfil (motorista/monitor visualizam apenas suas escalas e linhas vinculadas)
        if ($linkedLinhaIds !== null) {
            $queryLinhas->whereIn('id', $linkedLinhaIds);
        }

        if (!empty($linhaFiltro)) {
            $queryLinhas->where('id', $linhaFiltro);
        }
        $linhas = $queryLinhas->get();

        // Carrega todas as escalas do mês
        $queryEscalas = Escala::whereBetween('data', [$inicioMes->format('Y-m-d'), $fimMes->format('Y-m-d')])
            ->with([
                'motorista:id,nome,categoria_cnh',
                'motoristaTitular:id,nome',
                'monitor:id,nome',
                'veiculo:id,placa',
            ]);

        if ($linkedLinhaIds !== null) {
            $queryEscalas->whereIn('linha_id', $linkedLinhaIds);
        }

        $escalas = $queryEscalas->get();

        // Agrupa escalas por linha_id e data
        $escalasAgrupadas = [];
        $totalEscalas = 0;
        $totalTitulares = 0;
        $totalSubstitutos = 0;
        $totalPendentes = 0;

        foreach ($escalas as $esc) {
            $dataStr = $esc->data->format('Y-m-d');
            $escalasAgrupadas[$esc->linha_id][$dataStr] = [
                'id' => $esc->id,
                'data' => $dataStr,
                'turno' => $esc->turno,
                'tipo_dia' => $esc->tipo_dia,
                'status' => $esc->status,
                'motorista_id' => $esc->motorista_id,
                'motorista_nome' => $esc->motorista?->nome ?? 'N/A',
                'is_substituto' => (bool) $esc->is_substituto,
                'motorista_titular_id' => $esc->motorista_titular_id,
                'motorista_titular_nome' => $esc->motoristaTitular?->nome,
                'motivo_substituicao' => $esc->motivo_substituicao,
                'monitor_id' => $esc->monitor_id,
                'monitor_nome' => $esc->monitor?->nome,
                'veiculo_placa' => $esc->veiculo?->placa ?? 'N/A',
            ];

            $totalEscalas++;
            if ($esc->status === 'PENDENTE_SUBSTITUTO') {
                $totalPendentes++;
            } elseif ($esc->is_substituto) {
                $totalSubstitutos++;
            } else {
                $totalTitulares++;
            }
        }

        // Monta grade por linha
        $gradeLinhas = $linhas->map(function ($l) use ($escalasAgrupadas) {
            return [
                'id' => $l->id,
                'nome' => $l->nome,
                'tipo_itinerario' => $l->tipo_itinerario,
                'turno' => $l->turno ?: 'MANHA',
                'veiculo_placa' => $l->veiculo?->placa ?? 'Sem veículo',
                'motorista_titular' => $l->motoristaTitular ? [
                    'id' => $l->motoristaTitular->id,
                    'nome' => $l->motoristaTitular->nome,
                ] : null,
                'monitor_titular' => $l->monitorTitular ? [
                    'id' => $l->monitorTitular->id,
                    'nome' => $l->monitorTitular->nome,
                ] : null,
                'escalas_por_dia' => $escalasAgrupadas[$l->id] ?? [],
            ];
        });

        // Opções para formulários e filtros
        $linhasOptionsQuery = Linha::select('id', 'nome')->orderBy('nome');
        if ($linkedLinhaIds !== null) {
            $linhasOptionsQuery->whereIn('id', $linkedLinhaIds);
        }
        $todasLinhasOptions = $linhasOptionsQuery->get();
        $todosMotoristasOptions = Motorista::select('id', 'nome', 'categoria_cnh')
            ->where('status', 'ATIVO')
            ->orderBy('nome')
            ->get();
        $todosMonitoresOptions = Monitor::select('id', 'nome', 'telefone')
            ->where('status', 'ATIVO')
            ->orderBy('nome')
            ->get();

        $mesesNomes = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ];

        return [
            'grade' => $gradeLinhas,
            'dias_do_mes' => $diasDoMes,
            'periodo' => [
                'ano' => $ano,
                'mes' => $mes,
                'mes_nome' => $mesesNomes[$mes] ?? '',
                'rotulo' => ($mesesNomes[$mes] ?? '') . ' de ' . $ano,
            ],
            'filters' => [
                'ano' => $ano,
                'mes' => $mes,
                'linha_id' => $linhaFiltro,
            ],
            'stats' => [
                'total_escalas' => $totalEscalas,
                'total_titulares' => $totalTitulares,
                'total_substitutos' => $totalSubstitutos,
                'total_pendentes' => $totalPendentes,
            ],
            'options' => [
                'linhas' => $todasLinhasOptions,
                'motoristas' => $todosMotoristasOptions,
                'monitores' => $todosMonitoresOptions,
                'meses' => array_map(fn($num, $nome) => ['value' => $num, 'label' => $nome], array_keys($mesesNomes), $mesesNomes),
                'anos' => [2025, 2026, 2027],
            ],
        ];
    }
}
