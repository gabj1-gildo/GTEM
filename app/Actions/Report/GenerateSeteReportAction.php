<?php

namespace App\Actions\Report;

use App\Models\AnoLetivo;
use App\Models\Escola;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class GenerateSeteReportAction
{
    public function execute(Request $request, int $anoLetivo = 2026): array
    {
        $escolaId = $request->input('escola_id');
        $linhaId = $request->input('linha_id');
        $turno = $request->input('turno');
        $localizacao = $request->input('localizacao');
        $search = $request->input('search');

        $matriculas = $this->buildQuery($request, $anoLetivo)->get();

        $registros = $matriculas->map(fn (MatriculaTransporte $m) => self::formatRow($m))->values();

        // Caso o filtro de localização (RURAL/URBANA) esteja ativo, filtra de forma consistente com a regra calculada
        if (!empty($localizacao)) {
            $alvo = mb_strtoupper($localizacao, 'UTF-8') === 'URBANA' ? 'Urbana' : 'Rural';
            $registros = $registros->filter(fn (array $r) => $r['localizacao_aluno'] === $alvo)->values();
        }

        $totalAlunos = $registros->count();
        $ruralCount = $registros->where('localizacao_aluno', 'Rural')->count();
        $urbanaCount = $registros->where('localizacao_aluno', 'Urbana')->count();
        $fundamentalCount = $registros->where('nivel', 'Fundamental')->count();
        $medioCount = $registros->where('nivel', 'Médio')->count();
        $outroNivelCount = $totalAlunos - ($fundamentalCount + $medioCount);

        return [
            'ano_letivo' => $anoLetivo,
            'filters' => [
                'ano_letivo' => $anoLetivo,
                'escola_id' => $escolaId,
                'linha_id' => $linhaId,
                'turno' => $turno,
                'localizacao' => $localizacao,
                'search' => $search,
            ],
            'kpis' => [
                'total_alunos' => $totalAlunos,
                'rural_count' => $ruralCount,
                'urbana_count' => $urbanaCount,
                'fundamental_count' => $fundamentalCount,
                'medio_count' => $medioCount,
                'outro_nivel_count' => $outroNivelCount,
            ],
            'registros' => $registros,
            'options' => [
                'anos_letivos' => AnoLetivo::orderBy('ano', 'desc')->get(['id', 'ano', 'nome', 'ativo']),
                'escolas' => Escola::orderBy('nome')->get(['id', 'nome', 'rede']),
                'linhas' => Linha::where('ano_letivo', $anoLetivo)->orderBy('nome')->get(['id', 'nome', 'tipo_itinerario']),
            ],
        ];
    }

    public function buildQuery(Request $request, int $anoLetivo = 2026): Builder
    {
        $query = MatriculaTransporte::with(['aluno.responsavel', 'escola', 'linha'])
            ->where('ano_letivo', $anoLetivo)
            ->where('status_vaga', 'ATIVA');

        if ($request->filled('escola_id')) {
            $query->where('escola_id', $request->input('escola_id'));
        }

        if ($request->filled('linha_id')) {
            $query->where('linha_id', $request->input('linha_id'));
        }

        if ($request->filled('turno')) {
            $query->where('turno', $request->input('turno'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->whereHas('aluno', function (Builder $aq) use ($search) {
                $aq->where('nome', 'ilike', "%{$search}%")
                    ->orWhereHas('responsavel', function (Builder $rq) use ($search) {
                        $rq->where('nome', 'ilike', "%{$search}%");
                    });
            });
        }

        return $query->join('alunos', 'matriculas_transporte.aluno_id', '=', 'alunos.id')
            ->orderBy('alunos.nome', 'asc')
            ->select('matriculas_transporte.*');
    }

    public static function formatRow(MatriculaTransporte $m): array
    {
        $aluno = $m->aluno;
        $responsavel = $aluno?->responsavel;

        return [
            'id' => $m->id,
            'aluno_id' => $m->aluno_id,
            'nome_aluno' => $aluno?->nome ?? 'NÃO INFORMADO',
            'data_nascimento' => $aluno?->data_nascimento?->format('d/m/Y') ?? '—',
            'sexo' => self::formatSexo($aluno?->sexo),
            'cor' => self::formatCor($aluno?->cor_raca),
            'nome_responsavel' => $responsavel?->nome ?: ($aluno?->nome_mae ?: ($aluno?->nome_pai ?: 'NÃO INFORMADO')),
            'grau_parentesco' => self::formatGrauParentesco($aluno?->parentesco_responsavel),
            'endereco_aluno' => self::formatEndereco($aluno, $responsavel),
            'localizacao_aluno' => self::formatLocalizacao($m),
            'nivel' => self::formatNivel($m),
            'turno' => self::formatTurno($m->turno),
            'escola_nome' => $m->escola?->nome ?? '—',
            'linha_nome' => $m->linha?->nome ?? '—',
        ];
    }

    public static function formatSexo(?string $sexo): string
    {
        return match (mb_strtoupper((string) $sexo, 'UTF-8')) {
            'MASCULINO', 'M' => 'Masculino',
            'FEMININO', 'F' => 'Feminino',
            'OUTRO' => 'Outro',
            default => 'Não Informado',
        };
    }

    public static function formatCor(?string $cor): string
    {
        return match (mb_strtoupper((string) $cor, 'UTF-8')) {
            'BRANCA' => 'Branca',
            'PRETA' => 'Preta',
            'PARDA' => 'Parda',
            'AMARELA' => 'Amarela',
            'INDIGENA', 'INDÍGENA' => 'Indígena',
            default => 'Não Declarada',
        };
    }

    /**
     * Padrão SETE:
     * - "Pai, Mãe, Padrastro, ou Madrasta"
     * - "Avô ou Avó"
     * - "Irmão ou Irmã"
     * - "Outro Parente"
     */
    public static function formatGrauParentesco(?string $parentesco): string
    {
        return match (mb_strtoupper(trim((string) $parentesco), 'UTF-8')) {
            'MAE', 'MÃE', 'PAI', 'PADRASTO', 'MADRASTA', 'PAI_MAE_PADRASTO_MADRASTA' => 'Pai, Mãe, Padrastro, ou Madrasta',
            'AVO', 'AVÔ', 'AVÓ', 'AVO_AVO' => 'Avô ou Avó',
            'IRMAO', 'IRMÃO', 'IRMA', 'IRMÃ', 'IRMAO_IRMA' => 'Irmão ou Irmã',
            'OUTRO', 'OUTRO_PARENTE' => 'Outro Parente',
            default => 'Pai, Mãe, Padrastro, ou Madrasta',
        };
    }

    public static function formatEndereco($aluno, $responsavel): string
    {
        $logradouro = trim((string) ($aluno?->endereco ?: $responsavel?->endereco_residencial ?: ''));
        $numero = !empty($aluno?->numero) ? ', ' . trim((string) $aluno->numero) : '';
        $complemento = !empty($aluno?->complemento) ? ' (' . trim((string) $aluno->complemento) . ')' : '';
        $bairro = trim((string) ($aluno?->bairro ?: $responsavel?->bairro_comunidade ?: ''));

        $partes = array_filter([
            $logradouro ? "{$logradouro}{$numero}{$complemento}" : null,
            $bairro ?: null,
        ]);

        return !empty($partes) ? implode(' - ', $partes) : 'Zona Rural de Pirapora';
    }

    public static function formatLocalizacao(MatriculaTransporte $m): string
    {
        $zonaResp = mb_strtoupper((string) ($m->aluno?->responsavel?->zona ?? ''), 'UTF-8');
        if ($zonaResp === 'URBANA') {
            return 'Urbana';
        }
        if ($zonaResp === 'RURAL') {
            return 'Rural';
        }

        $tipoLinha = mb_strtoupper((string) ($m->linha?->tipo_itinerario ?? 'RURAL'), 'UTF-8');

        return $tipoLinha === 'URBANA' ? 'Urbana' : 'Rural';
    }

    public static function formatNivel(MatriculaTransporte $m): string
    {
        $desc = mb_strtoupper(
            trim(($m->serie ?? '') . ' ' . ($m->escola?->series_atendidas ?? '')),
            'UTF-8'
        );

        if (str_contains($desc, 'MÉDIO') || str_contains($desc, 'MEDIO') || str_contains($desc, 'EM')) {
            return 'Médio';
        }

        if (
            str_contains($desc, 'FUNDAMENTAL') ||
            str_contains($desc, 'º ANO') ||
            str_contains($desc, '° ANO') ||
            str_contains($desc, 'EJA')
        ) {
            return 'Fundamental';
        }

        if (
            str_contains($desc, 'INFANTIL') ||
            str_contains($desc, 'CRECHE') ||
            str_contains($desc, 'PRÉ') ||
            str_contains($desc, 'PRE') ||
            str_contains($desc, 'MATERNAL') ||
            str_contains($desc, 'BERÇÁRIO')
        ) {
            return 'Infantil';
        }

        return $desc !== '' ? 'Outro' : 'Fundamental';
    }

    public static function formatTurno(?string $turno): string
    {
        return match (mb_strtoupper((string) $turno, 'UTF-8')) {
            'MANHA', 'MANHÃ' => 'Manhã',
            'TARDE' => 'Tarde',
            'NOITE', 'NOTURNO' => 'Noite',
            'INTEGRAL' => 'Integral',
            default => $turno ?: 'Manhã',
        };
    }
}
