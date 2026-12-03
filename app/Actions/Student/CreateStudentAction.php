<?php

namespace App\Actions\Student;

use App\Actions\Rematricula\GenerateGuardianAccessCodeAction;
use App\Models\Aluno;
use App\Models\FilaEspera;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\Responsavel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateStudentAction
{
    public function __construct(
        protected GenerateGuardianAccessCodeAction $codeAction
    ) {}

    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // 1. Localizar ou Criar Responsável
            $cpfLimpo = !empty($data['responsavel_cpf']) ? preg_replace('/\D/', '', $data['responsavel_cpf']) : null;

            $responsavelQuery = Responsavel::query();
            if ($cpfLimpo) {
                $responsavelQuery->where('cpf', $cpfLimpo);
            } else {
                $responsavelQuery->where('nome', mb_strtoupper(trim($data['responsavel_nome']), 'UTF-8'));
            }

            $responsavel = $responsavelQuery->first();

            if (!$responsavel) {
                $responsavel = Responsavel::create([
                    'nome' => mb_strtoupper(trim($data['responsavel_nome']), 'UTF-8'),
                    'cpf' => $cpfLimpo,
                    'data_nascimento' => !empty($data['responsavel_data_nascimento']) ? $data['responsavel_data_nascimento'] : null,
                    'codigo_acesso' => $this->codeAction->execute(),
                    'telefone_principal' => $data['telefone_contato'] ?? $data['responsavel_telefone'] ?? '',
                    'telefone_secundario' => $data['telefone_contato_2'] ?? null,
                    'endereco_residencial' => $data['endereco'] ?? $data['responsavel_endereco'] ?? '',
                    'bairro_comunidade' => mb_strtoupper(trim($data['bairro'] ?? $data['responsavel_bairro'] ?? ''), 'UTF-8'),
                    'zona' => $data['zona'] ?? $data['responsavel_zona'] ?? 'RURAL',
                ]);
            } elseif (empty($responsavel->codigo_acesso)) {
                $responsavel->update([
                    'codigo_acesso' => $this->codeAction->execute(),
                ]);
            }

            // 2. Criar Aluno no Cadastro Permanente (bloqueando CPF duplicado)
            $alunoCpfLimpo = !empty($data['cpf']) ? preg_replace('/\D/', '', $data['cpf']) : null;

            if ($alunoCpfLimpo && Aluno::withTrashed()->where('cpf', $alunoCpfLimpo)->exists()) {
                throw ValidationException::withMessages([
                    'cpf' => 'Já existe um aluno cadastrado com este CPF.',
                ]);
            }

            $alunoData = [
                'responsavel_id' => $responsavel->id,
                'nome' => mb_strtoupper(trim($data['nome']), 'UTF-8'),
                'cpf' => $alunoCpfLimpo,
                'data_nascimento' => $data['data_nascimento'],
                'sexo' => $data['sexo'] ?? null,
                'matricula_escolar' => $data['matricula_escolar'] ?? null,
                'cor_raca' => $data['cor_raca'] ?? null,
                'nome_mae' => !empty($data['nome_mae']) ? mb_strtoupper(trim($data['nome_mae']), 'UTF-8') : null,
                'nome_pai' => !empty($data['nome_pai']) ? mb_strtoupper(trim($data['nome_pai']), 'UTF-8') : null,
                'parentesco_responsavel' => $data['parentesco_responsavel'] ?? 'MAE',
                'cep' => $data['cep'] ?? null,
                'endereco' => $data['endereco'] ?? null,
                'numero' => $data['numero'] ?? null,
                'complemento' => $data['complemento'] ?? null,
                'bairro' => $data['bairro'] ?? null,
                'cidade' => $data['cidade'] ?? 'Pirapora',
                'telefone_contato' => $data['telefone_contato'] ?? null,
                'telefone_contato_2' => $data['telefone_contato_2'] ?? null,
                'necessidades_especiais' => (bool) ($data['necessidades_especiais'] ?? false),
                'detalhes_medicos' => $data['detalhes_medicos'] ?? null,
                'status' => 'ATIVO',
            ];

            $aluno = Aluno::create($alunoData);

            // 3. Determinar Ano Letivo da Matrícula
            $anoLetivo = (int) ($data['ano_letivo'] ?? session('ano_letivo_selecionado') ?? \App\Models\AnoLetivo::getAtivo()->ano);

            // Verificar se o estudante já possui matrícula ativa para este ano e turno
            $matriculaExistente = MatriculaTransporte::where('aluno_id', $aluno->id)
                ->where('ano_letivo', $anoLetivo)
                ->where('status_vaga', 'ATIVA')
                ->where('turno', $data['turno'] ?? 'MANHA')
                ->first();

            if ($matriculaExistente) {
                return [
                    'aluno' => $aluno,
                    'em_espera' => false,
                    'matricula' => $matriculaExistente,
                    'mensagem' => "O estudante {$aluno->nome} já possui matrícula ativa na Linha {$matriculaExistente->linha?->nome} para o Ano Letivo {$anoLetivo}.",
                ];
            }

            // 4. RN-01: Verificação de Lotação do Veículo da Linha no Ano Letivo Alvo (com bloqueio pessimista)
            $linha = Linha::query()->with('veiculo')->whereKey($data['linha_id'])->lockForUpdate()->firstOrFail();
            $capacidadeMaxima = $linha->veiculo?->capacidade_passageiros ?? 30;

            $ocupacaoAtual = MatriculaTransporte::where('linha_id', $linha->id)
                ->where('ano_letivo', $anoLetivo)
                ->where('status_vaga', 'ATIVA')
                ->count();

            // 5. RN-02: Se lotação atingida, aloca automaticamente na Fila de Espera do Ano Letivo
            if ($ocupacaoAtual >= $capacidadeMaxima) {
                $proximaPosicao = FilaEspera::where('linha_id', $linha->id)
                    ->where('ano_letivo', $anoLetivo)
                    ->where('status', 'AGUARDANDO')
                    ->max('posicao') + 1;

                FilaEspera::create([
                    'aluno_id' => $aluno->id,
                    'linha_id' => $linha->id,
                    'escola_id' => $data['escola_id'],
                    'ano_letivo' => $anoLetivo,
                    'turno' => $data['turno'] ?? 'MANHA',
                    'posicao' => $proximaPosicao,
                    'status' => 'AGUARDANDO',
                    'observacoes' => "Vaga imediata indisponível no Ano Letivo {$anoLetivo}. Linha {$linha->nome} atingiu lotação máxima ({$ocupacaoAtual}/{$capacidadeMaxima}).",
                ]);

                $aluno->update(['status' => 'EM_ESPERA']);

                return [
                    'aluno' => $aluno,
                    'em_espera' => true,
                    'posicao_fila' => $proximaPosicao,
                    'mensagem' => "A linha {$linha->nome} atingiu lotação máxima no Ano Letivo {$anoLetivo} ({$capacidadeMaxima} passageiros). O estudante foi posicionado no #{$proximaPosicao} da Fila de Espera.",
                ];
            }

            // 6. Se há vagas, efetiva a Matrícula Anual com Termo
            $totalMatriculasAno = MatriculaTransporte::where('ano_letivo', $anoLetivo)->count() + 1;
            $numeroTermo = str_pad((string) $totalMatriculasAno, 4, '0', STR_PAD_LEFT) . '/' . $anoLetivo;

            // Gera Identificador Único de Matrícula Hierárquico: GTEM-0000/01, /02...
            $matriculasFamiliaCount = MatriculaTransporte::whereHas('aluno', function ($aq) use ($responsavel) {
                $aq->where('responsavel_id', $responsavel->id);
            })->count() + 1;
            $identificadorMatricula = sprintf('%s/%02d', $responsavel->codigo_acesso, $matriculasFamiliaCount);

            $matricula = MatriculaTransporte::create([
                'aluno_id' => $aluno->id,
                'linha_id' => $linha->id,
                'escola_id' => $data['escola_id'],
                'ano_letivo' => $anoLetivo,
                'numero_termo_anual' => $numeroTermo,
                'identificador_matricula' => $identificadorMatricula,
                'turno' => $data['turno'] ?? 'MANHA',
                'serie' => $data['serie'] ?? null,
                'ponto_embarque' => $data['ponto_embarque'] ?? null,
                'status_vaga' => 'ATIVA',
                'data_inicio' => Carbon::now()->toDateString(),
            ]);

            $aluno->update(['status' => 'ATIVO']);

            $escolaNome = \App\Models\Escola::where('id', $data['escola_id'])->value('nome') ?? 'Escola Municipal';
            $protocolo = sprintf('GTEM-%s/%d-S', str_pad((string) $totalMatriculasAno, 4, '0', STR_PAD_LEFT), $anoLetivo);

            return [
                'aluno' => $aluno,
                'em_espera' => false,
                'matricula' => $matricula,
                'termo_emitido' => [
                    'aluno_id' => $aluno->id,
                    'aluno_nome' => $aluno->nome,
                    'matricula_id' => $matricula->id,
                    'responsavel_nome' => $responsavel->nome,
                    'codigo_acesso' => $responsavel->codigo_acesso,
                    'identificador_matricula' => $identificadorMatricula,
                    'numero_termo_anual' => $numeroTermo,
                    'protocolo' => $protocolo,
                    'ano_letivo' => $anoLetivo,
                    'linha_nome' => $linha->nome,
                    'escola_nome' => $escolaNome,
                ],
                'mensagem' => "Estudante matriculado com sucesso na Linha {$linha->nome} para o Ano Letivo {$anoLetivo}! Termo de Matrícula ({$protocolo}) gerado.",
            ];
        });
    }
}
