<?php

namespace App\Actions\Student;

use App\Actions\Rematricula\GenerateGuardianAccessCodeAction;
use App\Models\Aluno;
use App\Models\AnoLetivo;
use App\Models\FilaEspera;
use App\Models\Linha;
use App\Models\MatriculaTransporte;
use App\Models\Responsavel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateStudentAction
{
    public function execute(Aluno $aluno, array $data): Aluno
    {
        return DB::transaction(function () use ($aluno, $data) {
            $anoLetivo = (int) ($data['ano_letivo'] ?? session('ano_letivo_selecionado') ?? (AnoLetivo::getAtivo()->ano ?? 2026));
            $newStatus = $data['status'] ?? $aluno->status;

            // 1. Atualizar Cadastro do Aluno (bloqueando CPF duplicado)
            $nomeLimpo = mb_strtoupper(trim(ltrim($data['nome'], '=')), 'UTF-8');
            $alunoCpfLimpo = !empty($data['cpf']) ? preg_replace('/\D/', '', $data['cpf']) : null;

            if ($alunoCpfLimpo && Aluno::withTrashed()->where('cpf', $alunoCpfLimpo)->where('id', '!=', $aluno->id)->exists()) {
                throw ValidationException::withMessages([
                    'cpf' => 'Já existe outro aluno cadastrado com este CPF.',
                ]);
            }

            $aluno->update([
                'nome' => $nomeLimpo,
                'cpf' => $alunoCpfLimpo,
                'data_nascimento' => $data['data_nascimento'],
                'sexo' => $data['sexo'] ?? $aluno->sexo,
                'matricula_escolar' => $data['matricula_escolar'] ?? null,
                'cor_raca' => $data['cor_raca'] ?? $aluno->cor_raca,
                'nome_mae' => !empty($data['nome_mae']) ? mb_strtoupper(trim($data['nome_mae']), 'UTF-8') : null,
                'nome_pai' => !empty($data['nome_pai']) ? mb_strtoupper(trim($data['nome_pai']), 'UTF-8') : null,
                'parentesco_responsavel' => $data['parentesco_responsavel'] ?? $aluno->parentesco_responsavel ?? 'MAE',
                'cep' => $data['cep'] ?? $aluno->cep,
                'endereco' => $data['endereco'] ?? $aluno->endereco,
                'numero' => $data['numero'] ?? $aluno->numero,
                'complemento' => $data['complemento'] ?? $aluno->complemento,
                'bairro' => $data['bairro'] ?? $aluno->bairro,
                'cidade' => $data['cidade'] ?? $aluno->cidade ?? 'Pirapora',
                'telefone_contato' => $data['telefone_contato'] ?? $aluno->telefone_contato,
                'telefone_contato_2' => $data['telefone_contato_2'] ?? $aluno->telefone_contato_2,
                'necessidades_especiais' => (bool) ($data['necessidades_especiais'] ?? false),
                'detalhes_medicos' => $data['detalhes_medicos'] ?? null,
                'status' => $newStatus,
            ]);

            // 2. Atualizar ou Reatribuir Responsável Legal (Sem violação de chave única de CPF)
            $cpfRespLimpo = !empty($data['responsavel_cpf']) ? preg_replace('/\D/', '', $data['responsavel_cpf']) : null;
            $nomeResp = !empty($data['responsavel_nome']) ? mb_strtoupper(trim($data['responsavel_nome']), 'UTF-8') : ($aluno->responsavel?->nome ?? 'NÃO INFORMADO');

            if ($cpfRespLimpo) {
                $responsavelExistente = Responsavel::where('cpf', $cpfRespLimpo)->first();

                if ($responsavelExistente) {
                    // Vincula o aluno a este responsável já existente na rede
                    $aluno->update(['responsavel_id' => $responsavelExistente->id]);
                    $aluno->setRelation('responsavel', $responsavelExistente);

                    // Atualiza dados de contato/endereço caso tenham sido informados
                    $responsavelExistente->update(array_filter([
                        'nome' => $nomeResp,
                        'telefone_principal' => $data['telefone_contato'] ?? $data['responsavel_telefone'] ?? null,
                        'telefone_secundario' => $data['telefone_contato_2'] ?? null,
                        'endereco_residencial' => $data['endereco'] ?? $data['responsavel_endereco'] ?? null,
                        'bairro_comunidade' => !empty($data['bairro']) ? mb_strtoupper(trim($data['bairro']), 'UTF-8') : null,
                        'zona' => $data['zona'] ?? null,
                    ]));
                } elseif ($aluno->responsavel) {
                    // Atualiza o responsável atual com o novo CPF e dados
                    $aluno->responsavel->update([
                        'nome' => $nomeResp,
                        'cpf' => $cpfRespLimpo,
                        'telefone_principal' => $data['telefone_contato'] ?? $data['responsavel_telefone'] ?? $aluno->responsavel->telefone_principal,
                        'telefone_secundario' => $data['telefone_contato_2'] ?? $aluno->responsavel->telefone_secundario,
                        'endereco_residencial' => $data['endereco'] ?? $data['responsavel_endereco'] ?? $aluno->responsavel->endereco_residencial,
                        'bairro_comunidade' => mb_strtoupper(trim($data['bairro'] ?? $data['responsavel_bairro'] ?? $aluno->responsavel->bairro_comunidade), 'UTF-8'),
                        'zona' => $data['zona'] ?? $data['responsavel_zona'] ?? $aluno->responsavel->zona ?? 'RURAL',
                    ]);
                } else {
                    // Cria responsável caso o aluno estivesse sem vínculo
                    $novoResp = Responsavel::create([
                        'nome' => $nomeResp,
                        'cpf' => $cpfRespLimpo,
                        'codigo_acesso' => (new GenerateGuardianAccessCodeAction())->execute(),
                        'telefone_principal' => $data['telefone_contato'] ?? $data['responsavel_telefone'] ?? '',
                        'telefone_secundario' => $data['telefone_contato_2'] ?? null,
                        'endereco_residencial' => $data['endereco'] ?? '',
                        'bairro_comunidade' => mb_strtoupper(trim($data['bairro'] ?? ''), 'UTF-8'),
                        'zona' => $data['zona'] ?? 'RURAL',
                    ]);
                    $aluno->update(['responsavel_id' => $novoResp->id]);
                    $aluno->setRelation('responsavel', $novoResp);
                }
            } elseif ($aluno->responsavel) {
                // Sem alteração de CPF, atualiza os demais dados cadastrais
                $aluno->responsavel->update([
                    'nome' => $nomeResp,
                    'telefone_principal' => $data['telefone_contato'] ?? $data['responsavel_telefone'] ?? $aluno->responsavel->telefone_principal,
                    'telefone_secundario' => $data['telefone_contato_2'] ?? $aluno->responsavel->telefone_secundario,
                    'endereco_residencial' => $data['endereco'] ?? $data['responsavel_endereco'] ?? $aluno->responsavel->endereco_residencial,
                    'bairro_comunidade' => mb_strtoupper(trim($data['bairro'] ?? $data['responsavel_bairro'] ?? $aluno->responsavel->bairro_comunidade), 'UTF-8'),
                    'zona' => $data['zona'] ?? $data['responsavel_zona'] ?? $aluno->responsavel->zona ?? 'RURAL',
                ]);
            }

            // 3. Gerenciamento de Status da Matrícula de Transporte
            $matricula = $aluno->matriculasTransporte()
                ->where('ano_letivo', $anoLetivo)
                ->where('status_vaga', 'ATIVA')
                ->first() ?? $aluno->matriculaAtiva;

            if (in_array($newStatus, ['DESISTENTE', 'TRANSFERIDO', 'CANCELADO_15_FALTAS', 'INATIVO'])) {
                // Aluno inativado ou desistente -> Libera vaga no transporte escolar
                if ($matricula) {
                    $matricula->update([
                        'status_vaga' => $newStatus === 'CANCELADO_15_FALTAS' ? 'CANCELADA' : $newStatus,
                        'data_fim' => Carbon::now()->toDateString(),
                    ]);
                }
            } elseif (!empty($data['linha_id']) && !empty($data['escola_id'])) {
                $targetLinhaId = (int) $data['linha_id'];
                $isSameLine = $matricula && $matricula->linha_id == $targetLinhaId && $matricula->status_vaga === 'ATIVA';

                // RN-01: Verificação de Lotação na Troca ou Ativação de Linha (com bloqueio pessimista)
                if (!$isSameLine) {
                    $linha = Linha::query()->with('veiculo')->whereKey($targetLinhaId)->lockForUpdate()->firstOrFail();
                    $capacidadeMaxima = $linha->veiculo?->capacidade_passageiros ?? 30;

                    $ocupacaoAtual = MatriculaTransporte::where('linha_id', $linha->id)
                        ->where('ano_letivo', $anoLetivo)
                        ->where('status_vaga', 'ATIVA')
                        ->where('aluno_id', '!=', $aluno->id)
                        ->count();

                    if ($ocupacaoAtual >= $capacidadeMaxima) {
                        // Linha Lotada: desvia para a Fila de Espera
                        if ($matricula) {
                            $matricula->update([
                                'status_vaga' => 'FILA_ESPERA',
                                'data_fim' => Carbon::now()->toDateString(),
                            ]);
                        }

                        $proximaPosicao = FilaEspera::where('linha_id', $linha->id)
                            ->where('ano_letivo', $anoLetivo)
                            ->where('status', 'AGUARDANDO')
                            ->max('posicao') + 1;

                        FilaEspera::updateOrCreate(
                            [
                                'aluno_id' => $aluno->id,
                                'linha_id' => $linha->id,
                                'ano_letivo' => $anoLetivo,
                            ],
                            [
                                'escola_id' => $data['escola_id'],
                                'turno' => $data['turno'] ?? 'MANHA',
                                'posicao' => $proximaPosicao,
                                'status' => 'AGUARDANDO',
                                'observacoes' => "Remanejado para Linha {$linha->nome}, porém lotação atingida no Ano Letivo {$anoLetivo} ({$ocupacaoAtual}/{$capacidadeMaxima}).",
                            ]
                        );

                        $aluno->update(['status' => 'EM_ESPERA']);

                        session()->flash('warning', "Atenção: A Linha {$linha->nome} atingiu a lotação máxima ({$capacidadeMaxima} lugares). O estudante foi posicionado na Fila de Espera (#{$proximaPosicao}).");

                        return $aluno->fresh(['responsavel', 'matriculaAtiva.linha', 'matriculaAtiva.escola']);
                    }
                }

                // Gera ou recupera identificador hierárquico GTEM-0000/01
                $responsavel = $aluno->responsavel;
                $codigoFamiliar = $responsavel?->codigo_acesso ?: sprintf('GTEM-%04d', $responsavel?->id ?? 1);
                $matriculasFamiliaCount = MatriculaTransporte::whereHas('aluno', function ($aq) use ($responsavel) {
                    $aq->where('responsavel_id', $responsavel?->id);
                })->count() + 1;
                $identificadorMatricula = sprintf('%s/%02d', $codigoFamiliar, $matriculasFamiliaCount);

                if ($matricula) {
                    $matricula->update([
                        'linha_id' => $data['linha_id'],
                        'escola_id' => $data['escola_id'],
                        'turno' => $data['turno'] ?? $matricula->turno,
                        'serie' => $data['serie'] ?? $matricula->serie,
                        'ponto_embarque' => $data['ponto_embarque'] ?? $matricula->ponto_embarque,
                        'identificador_matricula' => $matricula->identificador_matricula ?: $identificadorMatricula,
                        'status_vaga' => 'ATIVA',
                    ]);
                } else {
                    $totalMatriculasAno = MatriculaTransporte::where('ano_letivo', $anoLetivo)->count() + 1;
                    $numeroTermo = str_pad((string) $totalMatriculasAno, 4, '0', STR_PAD_LEFT) . '/' . $anoLetivo;

                    MatriculaTransporte::create([
                        'aluno_id' => $aluno->id,
                        'linha_id' => $data['linha_id'],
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
                }
            }

            return $aluno->fresh(['responsavel', 'matriculaAtiva.linha', 'matriculaAtiva.escola']);
        });
    }
}
