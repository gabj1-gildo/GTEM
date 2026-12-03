<?php

namespace App\Actions\Rematricula;

use App\Models\FilaEspera;
use App\Models\MatriculaTransporte;
use App\Models\Responsavel;
use App\Models\SolicitacaoRematricula;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class TrackRematriculaAction
{
    public function execute(string $protocolo, string $cpfResponsavel): array
    {
        $protocoloLimpo = strtoupper(trim($protocolo));
        $cpfLimpo = preg_replace('/\D/', '', $cpfResponsavel);

        if (strlen($cpfLimpo) !== 11) {
            throw ValidationException::withMessages([
                'cpf_responsavel' => 'O CPF do responsável legal deve conter 11 dígitos numéricos.',
            ]);
        }

        $formattedCpf = preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpfLimpo);

        // Busca pela combinação estrita de Protocolo e CPF do Responsável (Conformidade LGPD)
        $solicitacao = SolicitacaoRematricula::with([
            'responsavel',
            'itens.aluno',
            'itens.escola',
            'itens.linha.veiculo',
            'homologadoPor',
        ])
        ->where(function ($q) use ($protocoloLimpo) {
            $q->where('protocolo', 'ilike', $protocoloLimpo)
              ->orWhere('protocolo', 'ilike', "%{$protocoloLimpo}%");
        })
        ->whereHas('responsavel', function ($rq) use ($cpfLimpo, $formattedCpf) {
            $rq->where('cpf', 'ilike', $cpfLimpo)
               ->orWhere('cpf', 'ilike', $formattedCpf);

            if (\DB::connection()->getDriverName() === 'pgsql') {
                $rq->orWhereRaw("REGEXP_REPLACE(cpf, '[^0-9]', '', 'g') = ?", [$cpfLimpo]);
            }
        })
        ->first();

        if (!$solicitacao) {
            throw ValidationException::withMessages([
                'protocolo' => 'Nenhuma solicitação localizada com o Protocolo e CPF informados. Por favor, confira os dados do comprovante oficial.',
            ]);
        }

        // Monta itens com status detalhado
        $itensDetalhados = [];
        $possuiFilaEspera = false;
        $anoAlvo = $solicitacao->ano_letivo_alvo ?: Carbon::parse($solicitacao->created_at)->year;

        foreach ($solicitacao->itens as $item) {
            $statusItem = $item->status;
            $statusLabel = 'Pendente de análise';
            $posicaoFila = null;
            $numeroTermo = null;

            if ($statusItem === 'HOMOLOGADO') {
                $statusLabel = 'Vaga Deferida / Confirmada';

                // Busca termo emitido se houver
                $matricula = MatriculaTransporte::where('aluno_id', $item->aluno_id)
                    ->where('ano_letivo', $anoAlvo)
                    ->first();

                $numeroTermo = $matricula?->numero_termo_anual;
            } elseif ($statusItem === 'FILA_ESPERA') {
                $possuiFilaEspera = true;
                $fila = FilaEspera::where('linha_id', $item->linha_id)
                    ->where('aluno_id', $item->aluno_id)
                    ->where('ano_letivo', $anoAlvo)
                    ->first();

                $posicaoFila = $fila?->posicao;
                $statusLabel = $posicaoFila ? "Fila de Espera (Posição #{$posicaoFila})" : 'Fila de Espera (Linha Lotada)';
            } elseif ($statusItem === 'RECUSADO') {
                $statusLabel = 'Solicitação Indeferida';
            }

            $itensDetalhados[] = [
                'id' => $item->id,
                'aluno_id' => $item->aluno_id,
                'aluno_nome' => $item->aluno?->nome ?? 'Estudante',
                'escola_nome' => $item->escola?->nome ?? 'Escola Municipal',
                'linha_nome' => $item->linha?->nome ?? 'A definir pela SEMED',
                'linha_veiculo' => $item->linha?->veiculo?->placa ? "Ônibus {$item->linha->veiculo->placa}" : null,
                'turno' => $item->turno,
                'serie' => $item->serie,
                'status' => $statusItem,
                'status_label' => $statusLabel,
                'posicao_fila' => $posicaoFila,
                'numero_termo' => $numeroTermo,
            ];
        }

        // Status geral da solicitação
        $statusGeral = $solicitacao->status;
        $statusGeralLabel = 'Em Análise pela SEMED';
        $statusBadgeVariant = 'amber';

        if ($statusGeral === 'HOMOLOGADO') {
            if ($possuiFilaEspera) {
                $statusGeralLabel = 'Homologado com Vaga em Fila de Espera';
                $statusBadgeVariant = 'blue';
            } else {
                $statusGeralLabel = 'Rematrícula Deferida & Confirmada';
                $statusBadgeVariant = 'emerald';
            }
        } elseif ($statusGeral === 'RECUSADO') {
            $statusGeralLabel = 'Solicitação Indeferida';
            $statusBadgeVariant = 'rose';
        }

        // Timeline de etapas
        $timeline = [
            [
                'step' => 1,
                'titulo' => 'Solicitação Recebida',
                'descricao' => 'Dados enviados pelo responsável legal via Portal da Família.',
                'data' => $solicitacao->created_at->format('d/m/Y H:i'),
                'concluido' => true,
            ],
            [
                'step' => 2,
                'titulo' => 'Triagem & Validação de Zoneamento',
                'descricao' => 'Conferência de endereço, agrupamento familiar e capacidade dos veículos.',
                'data' => $solicitacao->homologado_em ? $solicitacao->homologado_em->format('d/m/Y H:i') : 'Em andamento',
                'concluido' => in_array($statusGeral, ['HOMOLOGADO', 'RECUSADO']),
            ],
            [
                'step' => 3,
                'titulo' => $statusGeral === 'RECUSADO' ? 'Processo Indeferido' : 'Homologação e Autorização de Embarque',
                'descricao' => $statusGeral === 'RECUSADO'
                    ? ($solicitacao->observacoes ?: 'Solicitação indeferida pela equipe da SEMED.')
                    : ($statusGeral === 'HOMOLOGADO'
                        ? 'Vagas reservadas no sistema municipal de transporte.'
                        : 'Aguardando parecer final da coordenação de transporte escolar.'),
                'data' => $solicitacao->homologado_em ? $solicitacao->homologado_em->format('d/m/Y H:i') : null,
                'concluido' => in_array($statusGeral, ['HOMOLOGADO', 'RECUSADO']),
                'alerta' => $statusGeral === 'RECUSADO',
            ],
        ];

        // Mascaramento de dados para proteção LGPD pública
        $cpfDigits = preg_replace('/\D/', '', (string) $solicitacao->responsavel?->cpf);
        $cpfMascarado = strlen($cpfDigits) === 11
            ? substr($cpfDigits, 0, 3) . '.***.***-' . substr($cpfDigits, -2)
            : '***.***.***-**';

        return [
            'protocolo' => $solicitacao->protocolo,
            'ano_letivo_alvo' => $anoAlvo,
            'data_envio' => $solicitacao->created_at->format('d/m/Y H:i'),
            'status' => $statusGeral,
            'status_label' => $statusGeralLabel,
            'status_badge_variant' => $statusBadgeVariant,
            'responsavel_nome' => $solicitacao->responsavel?->nome ?? 'Responsável',
            'responsavel_cpf_mascarado' => $cpfMascarado,
            'bairro_comunidade' => $solicitacao->responsavel?->bairro_comunidade ?? 'Pirapora/MG',
            'homologado_em' => $solicitacao->homologado_em ? $solicitacao->homologado_em->format('d/m/Y H:i') : null,
            'observacoes_semed' => $solicitacao->observacoes,
            'timeline' => $timeline,
            'dependentes' => $itensDetalhados,
        ];
    }
}
