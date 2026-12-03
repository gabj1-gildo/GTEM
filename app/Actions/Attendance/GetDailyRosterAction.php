<?php

namespace App\Actions\Attendance;

use App\Models\Escola;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\Motorista;
use App\Models\RegistroFrequencia;
use Carbon\Carbon;
use Illuminate\Http\Request;

class GetDailyRosterAction
{
    public function execute(Request $request): array
    {
        $data = $request->input('data', Carbon::today()->toDateString());
        $anoLetivo = (int) Carbon::parse($data)->year;
        $linhaId = $request->input('linha_id');
        $deveIniciar = $request->boolean('iniciar', false);
        $user = $request->user();
        $linkedLinhaIds = $user?->getLinkedLinhaIds();

        $linhasQuery = Linha::with(['veiculo', 'motoristaTitular', 'escolas:id,nome'])
            ->withCount(['matriculasTransporte' => function ($q) use ($anoLetivo) {
                $q->where('status_vaga', 'ATIVA')->where('ano_letivo', $anoLetivo);
            }])
            ->orderBy('nome');

        if ($linkedLinhaIds !== null) {
            $linhasQuery->whereIn('id', $linkedLinhaIds);
        }

        $linhas = $linhasQuery->get();

        $motoristas = collect(\Illuminate\Support\Facades\Cache::remember('options_motoristas_attendance_arr', 300, function () {
            return Motorista::select('id', 'nome', 'numero_cnh', 'categoria_cnh')
                ->where('status', 'ATIVO')
                ->orderBy('nome')
                ->get()
                ->toArray();
        }));

        $escolasTodas = collect(\Illuminate\Support\Facades\Cache::remember('options_escolas_attendance_arr', 300, function () {
            return Escola::select('id', 'nome', 'rede', 'endereco')
                ->orderBy('nome')
                ->get()
                ->toArray();
        }));

        $linhaSelecionada = !empty($linhaId) ? $linhas->firstWhere('id', (int) $linhaId) : null;

        $matriculas = [];
        $escolasLinha = [];
        $presentes = 0;
        $ausentes = 0;
        $alertasEvasao = 0;

        if ($linhaSelecionada && $deveIniciar) {
            $matriculasQuery = MatriculaTransporte::where('linha_id', $linhaSelecionada->id)
                ->where('status_vaga', 'ATIVA')
                ->where('ano_letivo', $anoLetivo)
                ->with(['aluno.responsavel', 'escola'])
                ->orderBy('ponto_embarque')
                ->get();

            $matriculaIds = $matriculasQuery->pluck('id');

            // Busca registros existentes para a data da chamada
            $registrosDoDia = RegistroFrequencia::whereIn('matricula_transporte_id', $matriculaIds)
                ->where('data', $data)
                ->get()
                ->keyBy('matricula_transporte_id');

            // Totais de presenças e faltas acumulados no ano
            $totaisAgregados = RegistroFrequencia::whereIn('matricula_transporte_id', $matriculaIds)
                ->selectRaw('matricula_transporte_id,
                    sum(case when presente = true then 1 else 0 end) as presencas,
                    sum(case when presente = false then 1 else 0 end) as faltas')
                ->groupBy('matricula_transporte_id')
                ->get()
                ->keyBy('matricula_transporte_id');

            // Histórico recente para cálculo de faltas consecutivas e modal de detalhes
            $registrosHistorico = RegistroFrequencia::whereIn('matricula_transporte_id', $matriculaIds)
                ->orderBy('data', 'desc')
                ->get()
                ->groupBy('matricula_transporte_id');

            // Escolas atendidas nesta linha específica
            $escolasLinha = $matriculasQuery->pluck('escola')
                ->filter()
                ->unique('id')
                ->values()
                ->map(fn ($esc) => [
                    'id' => $esc->id,
                    'nome' => $esc->nome,
                ])
                ->all();

            foreach ($matriculasQuery as $mat) {
                $regDia = $registrosDoDia->get($mat->id);
                $estaPresente = $regDia ? (bool) $regDia->presente : true;
                $justificativa = $regDia?->justificativa;

                $historicoAluno = $registrosHistorico->get($mat->id) ?? collect();
                $faltasConsecutivas = 0;
                foreach ($historicoAluno as $rec) {
                    if (!$rec->presente) {
                        $faltasConsecutivas++;
                    } else {
                        break;
                    }
                }

                $totais = $totaisAgregados->get($mat->id);
                $totPresencas = (int) ($totais?->presencas ?? 0);
                $totFaltas = (int) ($totais?->faltas ?? 0);
                $soma = $totPresencas + $totFaltas;
                $taxaAssiduidade = $soma > 0 ? round(($totPresencas / $soma) * 100, 1) : 100.0;

                if ($estaPresente) {
                    $presentes++;
                } else {
                    $ausentes++;
                }

                if ($faltasConsecutivas >= 10) {
                    $alertasEvasao++;
                }

                $historicoFormatado = $historicoAluno->take(15)->map(fn ($h) => [
                    'data' => Carbon::parse($h->data)->format('d/m/Y'),
                    'presente' => (bool) $h->presente,
                    'justificativa' => $h->justificativa,
                ])->values()->all();

                $matriculas[] = [
                    'matricula_id' => $mat->id,
                    'aluno_id' => $mat->aluno_id,
                    'aluno_nome' => $mat->aluno->nome,
                    'escola_id' => $mat->escola_id,
                    'escola_nome' => $mat->escola?->nome ?? 'Escola não informada',
                    'turno' => $mat->turno,
                    'serie' => $mat->serie,
                    'ponto_embarque' => $mat->ponto_embarque,
                    'responsavel_nome' => $mat->aluno->responsavel?->nome ?? 'Não informado',
                    'responsavel_telefone' => $mat->aluno->responsavel?->telefone_principal ?? '',
                    'presente' => $estaPresente,
                    'justificativa' => $justificativa,
                    'total_presencas' => $totPresencas,
                    'total_faltas' => $totFaltas,
                    'taxa_assiduidade' => $taxaAssiduidade,
                    'faltas_consecutivas' => $faltasConsecutivas,
                    'risco_evasao' => $faltasConsecutivas >= 10 && $faltasConsecutivas < 15,
                    'cancelado_15_faltas' => $faltasConsecutivas >= 15,
                    'historico' => $historicoFormatado,
                ];
            }
        }

        // Carregar dataset para a consulta e pesquisa geral de alunos, linhas ou escolas (com cache de 60s)
        $alunosConsultaCacheKey = 'attendance_consultation_dataset_' . $anoLetivo . '_' . ($linkedLinhaIds ? implode('_', $linkedLinhaIds) : 'all');
        $alunosConsulta = \Illuminate\Support\Facades\Cache::remember($alunosConsultaCacheKey, 60, function () use ($anoLetivo, $linkedLinhaIds) {
            $todasMatriculasQuery = MatriculaTransporte::where('status_vaga', 'ATIVA')
                ->where('ano_letivo', $anoLetivo)
                ->with(['aluno.responsavel', 'escola:id,nome', 'linha:id,nome,turno']);

            if ($linkedLinhaIds !== null) {
                $todasMatriculasQuery->whereIn('linha_id', $linkedLinhaIds);
            }

            $todasMatriculas = $todasMatriculasQuery->orderBy('id')->get();
            $todasMatIds = $todasMatriculas->pluck('id');

            $totaisGerais = RegistroFrequencia::whereIn('matricula_transporte_id', $todasMatIds)
                ->selectRaw('matricula_transporte_id,
                    sum(case when presente = true then 1 else 0 end) as presencas,
                    sum(case when presente = false then 1 else 0 end) as faltas')
                ->groupBy('matricula_transporte_id')
                ->get()
                ->keyBy('matricula_transporte_id');

            $historicoGeral = RegistroFrequencia::whereIn('matricula_transporte_id', $todasMatIds)
                ->orderBy('data', 'desc')
                ->get()
                ->groupBy('matricula_transporte_id');

            $dataset = [];
            foreach ($todasMatriculas as $mat) {
                $tot = $totaisGerais->get($mat->id);
                $pCount = (int) ($tot?->presencas ?? 0);
                $fCount = (int) ($tot?->faltas ?? 0);
                $soma = $pCount + $fCount;
                $taxa = $soma > 0 ? round(($pCount / $soma) * 100, 1) : 100.0;

                $hist = $historicoGeral->get($mat->id) ?? collect();
                $faltasCons = 0;
                foreach ($hist as $rec) {
                    if (!$rec->presente) {
                        $faltasCons++;
                    } else {
                        break;
                    }
                }

                $dataset[] = [
                    'matricula_id' => $mat->id,
                    'aluno_id' => $mat->aluno_id,
                    'aluno_nome' => $mat->aluno->nome,
                    'escola_id' => $mat->escola_id,
                    'escola_nome' => $mat->escola?->nome ?? 'Escola não informada',
                    'linha_id' => $mat->linha_id,
                    'linha_nome' => $mat->linha?->nome ?? 'Linha não vinculada',
                    'turno' => $mat->turno,
                    'serie' => $mat->serie,
                    'ponto_embarque' => $mat->ponto_embarque,
                    'responsavel_nome' => $mat->aluno->responsavel?->nome ?? 'Não informado',
                    'responsavel_telefone' => $mat->aluno->responsavel?->telefone_principal ?? '',
                    'total_presencas' => $pCount,
                    'total_faltas' => $fCount,
                    'taxa_assiduidade' => $taxa,
                    'faltas_consecutivas' => $faltasCons,
                    'risco_evasao' => $faltasCons >= 10 && $faltasCons < 15,
                    'cancelado_15_faltas' => $faltasCons >= 15,
                    'historico' => $hist->take(15)->map(fn ($h) => [
                        'data' => Carbon::parse($h->data)->format('d/m/Y'),
                        'presente' => (bool) $h->presente,
                        'justificativa' => $h->justificativa,
                    ])->values()->all(),
                ];
            }

            return $dataset;
        });

        $totalAlunos = count($matriculas);
        $taxaPresenca = $totalAlunos > 0 ? round(($presentes / $totalAlunos) * 100) : 100;

        return [
            'data' => $data,
            'linha_id' => (int) $linhaId,
            'iniciada' => (bool) ($linhaSelecionada && $deveIniciar),
            'motoristas' => $motoristas,
            'escolas_todas' => $escolasTodas->map(fn ($e) => [
                'id' => is_array($e) ? $e['id'] : $e->id,
                'nome' => is_array($e) ? $e['nome'] : $e->nome,
                'rede' => is_array($e) ? $e['rede'] : $e->rede,
                'bairro_comunidade' => is_array($e) ? ($e['endereco'] ?? '') : ($e->endereco ?? ''),
            ]),
            'escolas_linha' => $escolasLinha,
            'linha_selecionada' => $linhaSelecionada ? [
                'id' => $linhaSelecionada->id,
                'nome' => $linhaSelecionada->nome,
                'tipo_itinerario' => $linhaSelecionada->tipo_itinerario,
                'turno' => $linhaSelecionada->turno,
                'veiculo' => $linhaSelecionada->veiculo ? [
                    'id' => $linhaSelecionada->veiculo->id,
                    'placa' => $linhaSelecionada->veiculo->placa,
                    'modelo' => $linhaSelecionada->veiculo->modelo,
                    'capacidade_total' => $linhaSelecionada->veiculo->capacidade_passageiros ?? 0,
                ] : null,
                'motorista' => $linhaSelecionada->motoristaTitular ? [
                    'id' => $linhaSelecionada->motoristaTitular->id,
                    'nome' => $linhaSelecionada->motoristaTitular->nome,
                    'cnh' => $linhaSelecionada->motoristaTitular->numero_cnh,
                    'categoria_cnh' => $linhaSelecionada->motoristaTitular->categoria_cnh,
                ] : null,
            ] : null,
            'linhas_opcoes' => $linhas->map(fn ($l) => [
                'id' => $l->id,
                'nome' => $l->nome,
                'tipo_itinerario' => $l->tipo_itinerario,
                'turno' => $l->turno,
                'veiculo_id' => $l->veiculo_id,
                'veiculo_placa' => $l->veiculo?->placa,
                'veiculo_modelo' => $l->veiculo?->modelo,
                'motorista_id' => $l->motorista_id,
                'motorista_nome' => $l->motoristaTitular?->nome,
                'total_alunos' => $l->matriculas_transporte_count,
                'escolas_ids' => $l->escolas->pluck('id')->all(),
            ]),
            'passageiros' => $matriculas,
            'alunos_consulta' => $alunosConsulta,
            'stats' => [
                'total_alunos' => $totalAlunos,
                'presentes' => $presentes,
                'ausentes' => $ausentes,
                'taxa_presenca' => $taxaPresenca,
                'alertas_evasao_rn03' => $alertasEvasao,
            ],
        ];
    }
}

