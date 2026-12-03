<?php

namespace App\Actions\Rematricula;

use App\Models\Responsavel;
use App\Models\SolicitacaoRematricula;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SearchGuardianAction
{
    /**
     * Valida os 2 fatores de acesso do responsável legal no Portal da Família:
     * 1. CPF do Responsável Legal
     * 2. Código Familiar Único (GTEM-0000)
     *
     * @throws ValidationException
     */
    public function execute(array $data): array
    {
        $cpfLimpo = preg_replace('/\D/', '', $data['cpf'] ?? '');
        $codigoAcesso = $this->normalizeAccessCode($data['codigo_acesso'] ?? '');

        if (strlen($cpfLimpo) !== 11 || empty($codigoAcesso)) {
            throw ValidationException::withMessages([
                'acesso' => 'Informe um CPF válido (11 dígitos) e o Código Familiar (GTEM-0000).',
            ]);
        }

        // Localiza o responsável pelo CPF (com ou sem pontuação)
        $formattedCpf = preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $cpfLimpo);

        $responsavel = Responsavel::with([
            'alunos.matriculaAtiva.linha',
            'alunos.matriculaAtiva.escola',
        ])
            ->where(function ($q) use ($cpfLimpo, $formattedCpf) {
                $q->where('cpf', $cpfLimpo)
                  ->orWhere('cpf', $formattedCpf);

                if (DB::connection()->getDriverName() === 'pgsql') {
                    $q->orWhereRaw("REGEXP_REPLACE(cpf, '[^0-9]', '', 'g') = ?", [$cpfLimpo]);
                }
            })
            ->first();

        // 1. Se responsável existir, verifica bloqueio temporário por tentativas excessivas
        if ($responsavel && $responsavel->bloqueado_ate && $responsavel->bloqueado_ate->isFuture()) {
            $minutos = now()->diffInMinutes($responsavel->bloqueado_ate) + 1;
            throw ValidationException::withMessages([
                'acesso' => "Acesso temporariamente bloqueado por excesso de tentativas incorretas. Tente novamente em {$minutos} minuto(s) ou procure a SEMED.",
            ]);
        }

        // 2. Validação segura dos 2 fatores (CPF + Código Familiar)
        $isValido = false;
        if ($responsavel && !empty($responsavel->codigo_acesso)) {
            $storedCode = strtoupper(trim((string) $responsavel->codigo_acesso));
            $isValido = hash_equals($storedCode, $codigoAcesso);
        }

        // 3. Se inválido, incrementa tentativas falhas e bloqueia por 15 min ao atingir 5 erros
        if (!$isValido) {
            if ($responsavel) {
                $responsavel->tentativas_falhas = ($responsavel->tentativas_falhas ?? 0) + 1;
                if ($responsavel->tentativas_falhas >= 5) {
                    $responsavel->bloqueado_ate = now()->addMinutes(15);
                }
                $responsavel->save();
            }

            throw ValidationException::withMessages([
                'acesso' => 'Dados de acesso não conferem. Verifique o CPF do responsável e o Código Familiar (GTEM-0000) fornecido pela escola ou SEMED.',
            ]);
        }

        // 4. Sucesso: zera tentativas, registra acesso e carrega dependentes + solicitações anteriores
        $responsavel->update([
            'tentativas_falhas' => 0,
            'bloqueado_ate' => null,
            'ultimo_acesso_em' => now(),
        ]);

        $filhos = $responsavel->alunos->map(function ($aluno) {
            $mat = $aluno->matriculaAtiva;

            return [
                'aluno_id' => $aluno->id,
                'nome' => $aluno->nome,
                'data_nascimento' => $aluno->data_nascimento?->format('d/m/Y') ?? '',
                'escola_id' => $mat?->escola_id ?? 1,
                'linha_id' => $mat?->linha_id ?? 1,
                'turno' => $mat?->turno ?? 'MANHA',
                'serie' => $mat?->serie ?? '',
                'ponto_embarque' => $mat?->ponto_embarque ?? '',
                'selecionado' => true,
            ];
        });

        $solicitacoesRecentes = SolicitacaoRematricula::with([
            'itens.aluno:id,nome',
            'itens.escola:id,nome',
            'itens.linha:id,nome',
        ])
            ->where('responsavel_id', $responsavel->id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(function (SolicitacaoRematricula $sol) {
                $anoAlvo = (int) ($sol->ano_letivo_alvo ?: $sol->created_at->year);
                $statusLabel = match ($sol->status) {
                    'HOMOLOGADO' => 'Deferida & Homologada',
                    'RECUSADO' => 'Solicitação Indeferida',
                    default => 'Em Análise pela SEMED',
                };

                return [
                    'id' => $sol->id,
                    'protocolo' => $sol->protocolo,
                    'ano_letivo_alvo' => $anoAlvo,
                    'status' => $sol->status,
                    'status_label' => $statusLabel,
                    'data_envio' => $sol->created_at->format('d/m/Y H:i'),
                    'observacoes' => $sol->observacoes,
                    'itens' => $sol->itens->map(fn ($it) => [
                        'id' => $it->id,
                        'aluno_id' => $it->aluno_id,
                        'aluno_nome' => $it->aluno?->nome ?? 'Estudante',
                        'escola_nome' => $it->escola?->nome ?? 'Escola Municipal',
                        'linha_nome' => $it->linha?->nome ?? 'A definir pela SEMED',
                        'turno' => $it->turno,
                        'serie' => $it->serie,
                        'status' => $it->status,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        $cpfDigits = preg_replace('/\D/', '', (string) $responsavel->cpf);
        $cpfMascarado = strlen($cpfDigits) === 11
            ? substr($cpfDigits, 0, 3) . '.***.***-' . substr($cpfDigits, -2)
            : null;

        return [
            'id' => $responsavel->id,
            'nome' => $responsavel->nome,
            'cpf' => $cpfMascarado,
            'codigo_acesso' => $responsavel->codigo_acesso,
            'telefone_principal' => $responsavel->telefone_principal,
            'endereco_residencial' => $responsavel->endereco_residencial,
            'bairro_comunidade' => $responsavel->bairro_comunidade,
            'zona' => $responsavel->zona,
            'filhos' => $filhos,
            'solicitacoes_recentes' => $solicitacoesRecentes,
        ];
    }

    private function normalizeAccessCode(?string $rawCode): string
    {
        $clean = strtoupper(trim((string) $rawCode));
        if ($clean === '') {
            return '';
        }

        // Se o responsável digitou apenas os dígitos numéricos (ex: "42" ou "0042"), normaliza para GTEM-0042
        if (preg_match('/^\d{1,4}$/', $clean)) {
            return 'GTEM-' . str_pad($clean, 4, '0', STR_PAD_LEFT);
        }

        // Se digitou "GTEM-42", completa zeros à esquerda para 4 dígitos
        if (preg_match('/^GTEM-(\d{1,4})$/', $clean, $m)) {
            return 'GTEM-' . str_pad($m[1], 4, '0', STR_PAD_LEFT);
        }

        return $clean;
    }
}
