<?php

namespace App\Support;

use App\Models\Aluno;
use App\Models\SolicitacaoRematriculaItem;
use Illuminate\Support\Arr;

/**
 * Normaliza os dados do termo no formato esperado pelo Blade (PDF) e pelo Vue (preview).
 * Campos vazios viram "Não informado". `versao` e `observacoes` são opcionais: só aparecem
 * no layout quando preenchidos.
 */
final class TermoTransporteData
{
    public const NAO_INFORMADO = 'Não informado';

    /** Monte o array de entrada a partir do seu Model (ajuste os nomes dos campos). */
    public static function make(array $d): array
    {
        $v = fn (string $k, $default = self::NAO_INFORMADO) => filled(Arr::get($d, $k)) ? (string) Arr::get($d, $k) : $default;

        $anoLetivo = $v('ano_letivo', date('Y'));
        $rawProto = $v('protocolo', '');
        $defaultSuffix = str_ends_with(strtoupper($rawProto), '-R') ? 'R' : 'S';
        $protocolo = self::normalizeProtocolo($rawProto, $anoLetivo, $defaultSuffix);
        $numeroAutorizacao = $v('numero_autorizacao', self::extractNumeroAutorizacao($protocolo, $anoLetivo));
        $autorizadoPor = $v('autorizado_por', auth()->user()?->name ?: 'Servidor SEMED');

        $serie = $v('atendimento.serie', '');
        $turno = $v('atendimento.turno', '');

        $rawSolicitacao = mb_strtoupper(trim($v('solicitacao', 'Matrícula')));
        $isRematricula = in_array($rawSolicitacao, ['REMATRÍCULA', 'REMATRICULA', 'RENOVAÇÃO', 'RENOVACAO'], true);
        $solicitacao = $isRematricula ? 'Rematrícula' : 'Matrícula';

        $defaultDocs = $isRematricula
            ? config('termo_transporte.documentos_rematricula', [
                'Declaração escolar',
                'Comprovante de endereço',
            ])
            : config('termo_transporte.documentos_matricula', [
                'Certidão de nascimento',
                'Comprovante de endereço',
                'Declaração escolar',
            ]);

        $documentosSolicitados = Arr::get($d, 'documentos_solicitados');
        if (!is_array($documentosSolicitados) || empty($documentosSolicitados)) {
            $documentosSolicitados = $defaultDocs;
        }

        return [
            'protocolo'          => $protocolo,
            'numero_autorizacao' => $numeroAutorizacao,
            'autorizado_por'     => $autorizadoPor,
            'ano_letivo'         => $anoLetivo,
            'versao'             => $v('versao', null),
            'solicitacao'        => $solicitacao,
            'preparado_em'       => $v('preparado_em', ''),
            'aluno' => [
                'nome'       => $v('aluno.nome', ''),
                'nascimento' => $v('aluno.nascimento'),
                'cpf'        => $v('aluno.cpf'),
                'cor'        => $v('aluno.cor'),
                'sexo'       => $v('aluno.sexo'),
                'pai'        => $v('aluno.pai'),
                'mae'        => $v('aluno.mae'),
                'endereco'   => $v('aluno.endereco'),
            ],
            'responsavel' => [
                'nome'      => $v('responsavel.nome', ''),
                'cpf'       => $v('responsavel.cpf'),
                'vinculo'   => $v('responsavel.vinculo'),
                'telefone'  => $v('responsavel.telefone'),
                'telefone2' => $v('responsavel.telefone2'),
            ],
            'atendimento' => [
                'escola'         => $v('atendimento.escola'),
                'serie'          => $serie,
                'turno'          => $turno,
                'serie_turno'    => trim($serie . ($turno !== '' ? ' / ' . $turno : '')),
                'periodo'        => $v('atendimento.periodo'),
                'linha'          => $v('atendimento.linha', 'A definir'),
                'ponto_embarque' => $v('atendimento.ponto_embarque', 'Conforme itinerário da linha'),
            ],
            'documentos_solicitados' => array_values($documentosSolicitados),
            'observacoes' => $v('observacoes', null),
        ];
    }

    /**
     * Constrói o array normalizado diretamente a partir do Model Aluno do GTEM-TCC.
     */
    public static function fromAluno(Aluno $aluno): array
    {
        $aluno->loadMissing([
            'responsavel',
            'matriculasTransporte.linha.veiculo',
            'matriculasTransporte.escola',
            'matriculasTransporte.termoRecebidoPor',
            'matriculaAtiva.linha.veiculo',
            'matriculaAtiva.escola',
            'matriculaAtiva.termoRecebidoPor',
        ]);

        $matricula = $aluno->matriculaAtiva ?? $aluno->matriculasTransporte->first();
        $responsavel = $aluno->responsavel;

        $anoLetivo = $matricula?->ano_letivo ?? (int) date('Y');
        $termoNumero = $matricula?->numero_termo_anual ?? ('0001/' . $anoLetivo);

        $totalMatriculas = $aluno->matriculasTransporte->count();
        $isRematricula = $totalMatriculas > 1 || strtoupper((string) $matricula?->status_vaga) === 'RENOVADA';
        $solicitacao = $isRematricula ? 'Rematrícula' : 'Matrícula';

        // Extrai sequencial numérico (ex: de "001/2026" ou "TRM-2026-0001" ou ID da matrícula/aluno)
        $seqDigits = self::extractSequenceDigits($termoNumero, (int) ($matricula?->id ?: $aluno->id));
        $seq4 = str_pad($seqDigits, 4, '0', STR_PAD_LEFT);

        // Se o termoNumero ou identificador já tiver formato oficial GTEM, preserva;
        // caso contrário, no painel administrativo a emissão é pelo servidor (-S)
        if (preg_match('#^GTEM-\d{4}/\d{4}-[RS]$#i', trim((string) $termoNumero))) {
            $protocolo = strtoupper(trim((string) $termoNumero));
        } else {
            $protocolo = sprintf('GTEM-%s/%d-S', $seq4, $anoLetivo);
        }
        $numeroAutorizacao = sprintf('%s / %d', $seq4, $anoLetivo);
        $autorizadoPor = auth()->user()?->name
            ?: $matricula?->termoRecebidoPor?->name
            ?: 'Servidor SEMED';

        $vinculo = self::formatVinculo($aluno->parentesco_responsavel);
        $turno = self::formatTurno($matricula?->turno);
        $endereco = self::formatEndereco($aluno, $responsavel);

        $dataInicio = $matricula?->data_inicio ? $matricula->data_inicio->format('d/m/Y') : null;
        $dataFim = $matricula?->data_fim ? $matricula->data_fim->format('d/m/Y') : null;
        $periodo = ($dataInicio && $dataFim)
            ? "{$dataInicio} a {$dataFim}"
            : ($dataInicio ? "A partir de {$dataInicio} — Ano letivo {$anoLetivo}" : 'Período letivo; datas a definir pela secretaria');

        $linha = $matricula?->linha?->nome
            ? "{$matricula->linha->nome}" . ($matricula->linha->tipo_itinerario ? " ({$matricula->linha->tipo_itinerario})" : '')
            : 'A definir';

        $obsPartes = [];
        if ($aluno->necessidades_especiais) {
            $obsPartes[] = 'Atendimento PCD: ' . ($aluno->detalhes_medicos ?: 'Sim.');
        } elseif ($aluno->detalhes_medicos) {
            $obsPartes[] = $aluno->detalhes_medicos;
        }

        return self::make([
            'protocolo'          => $protocolo,
            'numero_autorizacao' => $numeroAutorizacao,
            'autorizado_por'     => $autorizadoPor,
            'ano_letivo'         => (string) $anoLetivo,
            'solicitacao'        => $solicitacao,
            'preparado_em'       => date('d/m/Y'),
            'aluno' => [
                'nome'       => $aluno->nome,
                'nascimento' => $aluno->data_nascimento?->format('d/m/Y'),
                'cpf'        => self::formatCpf($aluno->cpf),
                'cor'        => self::formatCorRaca($aluno->cor_raca),
                'sexo'       => self::formatSexo($aluno->sexo),
                'pai'        => $aluno->nome_pai,
                'mae'        => $aluno->nome_mae ?: $responsavel?->nome,
                'endereco'   => $endereco,
            ],
            'responsavel' => [
                'nome'      => $responsavel?->nome,
                'cpf'       => self::formatMaskedCpf($responsavel?->cpf),
                'vinculo'   => $vinculo,
                'telefone'  => self::formatPhone($aluno->telefone_contato ?: $responsavel?->telefone_principal),
                'telefone2' => self::formatPhone($aluno->telefone_contato_2 ?: $responsavel?->telefone_secundario),
            ],
            'atendimento' => [
                'escola'         => $matricula?->escola?->nome ?? 'Escola Municipal de Pirapora',
                'serie'          => $matricula?->serie ?: 'Ensino Regular',
                'turno'          => $turno,
                'periodo'        => $periodo,
                'linha'          => $linha,
                'ponto_embarque' => $matricula?->ponto_embarque ?: 'Conforme itinerário da linha',
            ],
            'observacoes' => !empty($obsPartes) ? implode(' ', $obsPartes) : null,
        ]);
    }

    /**
     * Constrói o array normalizado a partir de um item de Solicitação de Rematrícula.
     */
    public static function fromRematriculaItem(SolicitacaoRematriculaItem $item): array
    {
        $item->loadMissing([
            'solicitacaoRematricula.responsavel',
            'solicitacaoRematricula.homologadoPor',
            'aluno.responsavel',
            'aluno.matriculaAtiva.linha',
            'aluno.matriculasTransporte.linha',
            'escola',
            'linha',
        ]);

        $solicitacao = $item->solicitacaoRematricula;
        $aluno = $item->aluno;
        $responsavel = $solicitacao?->responsavel ?? $aluno?->responsavel;
        $matriculaAnterior = $aluno?->matriculaAtiva ?? $aluno?->matriculasTransporte?->first();

        $anoLetivo = $solicitacao?->ano_letivo_alvo ?? (int) date('Y');
        $rawProto = $solicitacao?->protocolo ?? '';

        if (!empty($rawProto) && preg_match('#^GTEM-\d{4}/\d{4}-[RS]$#i', trim($rawProto))) {
            $protocolo = strtoupper(trim($rawProto));
            $seqDigits = self::extractSequenceDigits($protocolo, 1);
        } else {
            $seqDigits = self::extractSequenceDigits($rawProto, (int) ($solicitacao?->id ?: $item->id ?: 1));
            $seq4 = str_pad($seqDigits, 4, '0', STR_PAD_LEFT);
            $origemSufixo = ($solicitacao?->homologado_por_user_id && auth()->check()) ? 'S' : 'R';
            $protocolo = sprintf('GTEM-%s/%d-%s', $seq4, $anoLetivo, $origemSufixo);
        }

        $numeroAutorizacao = sprintf('%s / %d', str_pad($seqDigits, 4, '0', STR_PAD_LEFT), $anoLetivo);
        $autorizadoPor = auth()->user()?->name
            ?: $solicitacao?->homologadoPor?->name
            ?: 'Servidor SEMED';

        $vinculo = self::formatVinculo($aluno?->parentesco_responsavel);
        $turno = self::formatTurno($item->turno ?: $matriculaAnterior?->turno);
        $endereco = $aluno ? self::formatEndereco($aluno, $responsavel) : ($responsavel?->endereco_residencial ?: null);

        $linhaModel = $item->linha;
        $linha = $linhaModel?->nome
            ? "{$linhaModel->nome}" . ($linhaModel->tipo_itinerario ? " ({$linhaModel->tipo_itinerario})" : '')
            : 'A definir';

        $obsPartes = [];
        if ($solicitacao?->observacoes) {
            $obsPartes[] = $solicitacao->observacoes;
        }
        if ($aluno?->necessidades_especiais) {
            $obsPartes[] = 'Atendimento PCD: ' . ($aluno->detalhes_medicos ?: 'Sim.');
        }

        return self::make([
            'protocolo'          => $protocolo,
            'numero_autorizacao' => $numeroAutorizacao,
            'autorizado_por'     => $autorizadoPor,
            'ano_letivo'         => (string) $anoLetivo,
            'solicitacao'        => 'Rematrícula',
            'preparado_em'       => $solicitacao?->created_at?->format('d/m/Y') ?? date('d/m/Y'),
            'aluno' => [
                'nome'       => $aluno?->nome,
                'nascimento' => $aluno?->data_nascimento?->format('d/m/Y'),
                'cpf'        => self::formatCpf($aluno?->cpf),
                'cor'        => self::formatCorRaca($aluno?->cor_raca),
                'sexo'       => self::formatSexo($aluno?->sexo),
                'pai'        => $aluno?->nome_pai,
                'mae'        => $aluno?->nome_mae ?: $responsavel?->nome,
                'endereco'   => $endereco,
            ],
            'responsavel' => [
                'nome'      => $responsavel?->nome,
                'cpf'       => self::formatMaskedCpf($responsavel?->cpf),
                'vinculo'   => $vinculo,
                'telefone'  => self::formatPhone($aluno?->telefone_contato ?: $responsavel?->telefone_principal),
                'telefone2' => self::formatPhone($aluno?->telefone_contato_2 ?: $responsavel?->telefone_secundario),
            ],
            'atendimento' => [
                'escola'         => $item->escola?->nome ?? $matriculaAnterior?->escola?->nome ?? 'Escola Municipal de Pirapora',
                'serie'          => $item->serie ?: $matriculaAnterior?->serie ?: 'Ensino Regular',
                'turno'          => $turno,
                'periodo'        => "Ano letivo {$anoLetivo}",
                'linha'          => $linha,
                'ponto_embarque' => $matriculaAnterior?->ponto_embarque ?: 'Conforme itinerário da linha',
            ],
            'observacoes' => !empty($obsPartes) ? implode(' ', $obsPartes) : null,
        ]);
    }

    /** Dados de exemplo para testar o layout. */
    public static function sample(): array
    {
        return self::make([
            'protocolo'          => 'GTEM-0001/2026',
            'numero_autorizacao' => '0001 / 2026',
            'autorizado_por'     => auth()->user()?->name ?: 'Administrador SEMED',
            'ano_letivo'         => '2026',
            'solicitacao'        => 'Matrícula',
            'preparado_em'       => '01/11/2026',
            'aluno' => [
                'nome' => 'Gildo Júnior', 'nascimento' => '22/10/2003', 'sexo' => 'Masculino',
                'endereco' => 'Rua Hilda Nepomuceno, 145 - Santo Antônio - Pirapora / MG - CEP 39272-132',
            ],
            'responsavel' => [
                'nome' => 'Milene Ferreira',
                'cpf' => '123.***.***-45',
                'vinculo' => 'Mãe',
                'telefone' => '(38) 99104-6845',
            ],
            'atendimento' => [
                'escola' => 'Escola Demonstração Horizonte',
                'serie' => '8º ano — Ensino fundamental', 'turno' => 'Manhã',
                'periodo' => 'Período letivo; datas a definir pela secretaria',
                'linha' => 'A definir',
                'ponto_embarque' => 'Ponto Central - Praça Santo Antônio',
            ],
        ]);
    }

    private static function extractSequenceDigits(string $value, int $fallback = 1): string
    {
        $trimmed = trim($value);
        if (preg_match('#^GTEM-(\d+)/\d{4}(?:-[RS])?$#i', $trimmed, $m)) {
            return (string) (int) $m[1];
        }
        if (preg_match('#^(\d+)/\d{4}$#', $trimmed, $m)) {
            return (string) (int) $m[1];
        }
        if (preg_match('#(?:REM|GTEM|TRM)-\d{4}-(\d+)$#i', $trimmed, $m)) {
            return (string) (int) $m[1];
        }
        if (preg_match('#(\d+)#', $trimmed, $m)) {
            return (string) (int) $m[1];
        }

        return (string) max(1, $fallback);
    }

    private static function normalizeProtocolo(string $protocolo, string $anoLetivo, string $defaultSuffix = 'S'): string
    {
        $trimmed = trim($protocolo);
        if (preg_match('#^GTEM-\d{4}/\d{4}-[RS]$#i', $trimmed)) {
            return strtoupper($trimmed);
        }
        if (preg_match('#^GTEM-(\d{4})/(\d{4})$#i', $trimmed, $m)) {
            return sprintf('GTEM-%s/%s-%s', $m[1], $m[2], strtoupper($defaultSuffix));
        }

        $seq = self::extractSequenceDigits($trimmed, 1);
        $ano = preg_replace('/\D/', '', $anoLetivo) ?: date('Y');

        return sprintf('GTEM-%s/%s-%s', str_pad($seq, 4, '0', STR_PAD_LEFT), $ano, strtoupper($defaultSuffix));
    }

    private static function extractNumeroAutorizacao(string $protocolo, string $anoLetivo): string
    {
        $seq = self::extractSequenceDigits($protocolo, 1);
        $ano = preg_replace('/\D/', '', $anoLetivo) ?: date('Y');

        return sprintf('%s / %s', str_pad($seq, 4, '0', STR_PAD_LEFT), $ano);
    }

    private static function formatVinculo(?string $parentesco): string
    {
        return match (strtoupper((string) $parentesco)) {
            'MAE', 'MÃE' => 'Mãe',
            'PAI' => 'Pai',
            'PADRASTO' => 'Padrasto',
            'MADRASTA' => 'Madrasta',
            'AVO', 'AVÓ', 'AVÔ' => 'Avô / Avó',
            'IRMAO', 'IRMÃO', 'IRMA', 'IRMÃ' => 'Irmão / Irmã',
            'TIO', 'TIA' => 'Tio / Tia',
            'OUTRO' => 'Outro Parente / Responsável',
            default => 'Mãe / Responsável',
        };
    }

    private static function formatTurno(?string $turno): string
    {
        return match ($turno) {
            'MANHA' => 'Manhã',
            'TARDE' => 'Tarde',
            'INTEGRAL' => 'Integral',
            'NOITE' => 'Noite',
            default => $turno ?: 'Manhã',
        };
    }

    private static function formatEndereco(Aluno $aluno, $responsavel): ?string
    {
        $logradouro = $aluno->endereco ?: $responsavel?->endereco_residencial ?: '';
        $numero = $aluno->numero ? ", {$aluno->numero}" : '';
        $complemento = $aluno->complemento ? " ({$aluno->complemento})" : '';
        $bairro = $aluno->bairro ?: $responsavel?->bairro_comunidade ?: '';
        $cidade = $aluno->cidade ?: 'Pirapora';
        $cep = $aluno->cep ? " - CEP {$aluno->cep}" : '';

        return $logradouro
            ? trim("{$logradouro}{$numero}{$complemento}" . ($bairro ? " - {$bairro}" : '') . " - {$cidade} / MG{$cep}")
            : null;
    }

    private static function formatCpf(?string $cpf): ?string
    {
        if (!$cpf) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $cpf);
        if (strlen($digits) !== 11) {
            return $cpf;
        }

        return substr($digits, 0, 3) . '.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-' . substr($digits, 9, 2);
    }

    public static function formatMaskedCpf(?string $cpf): ?string
    {
        if (!$cpf) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $cpf);
        if (strlen($digits) !== 11) {
            return $cpf;
        }

        return substr($digits, 0, 3) . '.***.***-' . substr($digits, 9, 2);
    }

    private static function formatPhone(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) === 11) {
            return '(' . substr($digits, 0, 2) . ') ' . substr($digits, 2, 5) . '-' . substr($digits, 7, 4);
        }
        if (strlen($digits) === 10) {
            return '(' . substr($digits, 0, 2) . ') ' . substr($digits, 2, 4) . '-' . substr($digits, 6, 4);
        }

        return $phone;
    }

    private static function formatCorRaca(?string $cor): ?string
    {
        if (!$cor) {
            return null;
        }

        return match (strtoupper($cor)) {
            'PARDA' => 'Parda',
            'BRANCA' => 'Branca',
            'PRETA' => 'Preta',
            'AMARELA' => 'Amarela',
            'INDIGENA', 'INDÍGENA' => 'Indígena',
            default => ucfirst(strtolower($cor)),
        };
    }

    private static function formatSexo(?string $sexo): ?string
    {
        if (!$sexo) {
            return null;
        }

        return match (strtoupper($sexo)) {
            'MASCULINO', 'M' => 'Masculino',
            'FEMININO', 'F' => 'Feminino',
            'OUTRO' => 'Outro',
            default => null,
        };
    }
}
