<?php

namespace App\Http\Requests\Student;

use App\Rules\CpfValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $cpfLimpo = !empty($this->cpf) ? preg_replace('/\D/', '', (string) $this->cpf) : null;
        $respCpfLimpo = !empty($this->responsavel_cpf) ? preg_replace('/\D/', '', (string) $this->responsavel_cpf) : null;

        $this->merge([
            'cpf' => $cpfLimpo ?: null,
            'responsavel_cpf' => $respCpfLimpo ?: null,
        ]);
    }

    public function rules(): array
    {
        $alunoId = $this->route('aluno')?->id ?? $this->route('aluno');

        return [
            // Dados do Aluno
            'nome' => ['required', 'string', 'max:255'],
            'cpf' => [
                'nullable',
                'string',
                'max:14',
                Rule::unique('alunos', 'cpf')->ignore($alunoId),
                new CpfValidationRule(),
            ],
            'data_nascimento' => ['required', 'date'],
            'sexo' => ['required', 'string', 'in:MASCULINO,FEMININO,OUTRO,NAO_INFORMADO'],
            'cor_raca' => ['required', 'string', 'in:BRANCA,PRETA,PARDA,AMARELA,INDIGENA,NAO_DECLARADA'],
            'nome_mae' => ['nullable', 'string', 'max:255'],
            'nome_pai' => ['nullable', 'string', 'max:255'],
            'matricula_escolar' => ['nullable', 'string', 'max:50'],
            'necessidades_especiais' => ['nullable', 'boolean'],
            'detalhes_medicos' => ['nullable', 'string'],
            'status' => ['nullable', 'string', 'in:ATIVO,EM_ESPERA,TRANSFERIDO,DESISTENTE,CANCELADO_15_FALTAS'],

            // Contato e Endereço com CEP
            'telefone_contato' => ['required', 'string', 'max:20'],
            'telefone_contato_2' => ['nullable', 'string', 'max:20'],
            'cep' => ['nullable', 'string', 'max:10'],
            'endereco' => ['required', 'string', 'max:255'],
            'numero' => ['nullable', 'string', 'max:20'],
            'complemento' => ['nullable', 'string', 'max:100'],
            'bairro' => ['required', 'string', 'max:100'],
            'cidade' => ['required', 'string', 'max:100'],
            'zona' => ['nullable', 'string', 'in:RURAL,URBANA'],

            // Dados do Responsável
            'parentesco_responsavel' => ['required', 'string', 'in:MAE,PAI,PADRASTO,MADRASTA,AVO,IRMAO,OUTRO'],
            'responsavel_nome' => ['required', 'string', 'max:255'],
            'responsavel_cpf' => ['required', 'string', 'max:14', new CpfValidationRule()],
            'responsavel_telefone' => ['nullable', 'string', 'max:20'],

            // Dados da Matrícula de Transporte
            'linha_id' => ['nullable', 'exists:linhas,id'],
            'escola_id' => ['nullable', 'exists:escolas,id'],
            'turno' => ['nullable', 'string', 'in:MANHA,TARDE,NOITE,INTEGRAL'],
            'serie' => ['nullable', 'string', 'max:50'],
            'ponto_embarque' => ['nullable', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome completo do aluno é obrigatório.',
            'cpf.unique' => 'Já existe outro aluno cadastrado com este CPF.',
            'data_nascimento.required' => 'A data de nascimento é obrigatória.',
            'sexo.required' => 'Informe o sexo do aluno.',
            'cor_raca.required' => 'Informe a cor/raça do aluno.',
            'telefone_contato.required' => 'O telefone principal de contato é obrigatório.',
            'endereco.required' => 'O endereço completo é obrigatório.',
            'bairro.required' => 'O bairro ou comunidade rural é obrigatório.',
            'parentesco_responsavel.required' => 'Defina quem é o responsável pelo aluno.',
            'responsavel_nome.required' => 'O nome do responsável é obrigatório.',
            'responsavel_cpf.required' => 'O CPF do responsável é obrigatório.',
        ];
    }
}
