<?php

namespace App\Http\Requests\Driver;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDriverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!empty($this->cpf)) {
            $this->merge([
                'cpf' => preg_replace('/\D/', '', (string) $this->cpf),
            ]);
        }
    }

    public function rules(): array
    {
        $driverId = $this->route('motorista')?->id ?? $this->route('motorista');

        return [
            'nome' => ['required', 'string', 'max:255'],
            'cpf' => [
                'required',
                'string',
                'max:14',
                Rule::unique('motoristas', 'cpf')->ignore($driverId),
            ],
            'data_nascimento' => ['nullable', 'date'],
            'matricula_funcional' => ['nullable', 'string', 'max:30'],
            'numero_cnh' => ['required', 'string', 'max:30'],
            'categoria_cnh' => ['required', 'string', 'in:D,AD,AE'],
            'validade_cnh' => ['required', 'date'],
            'validade_curso_transporte_escolar' => ['nullable', 'date'],
            'validade_curso_passageiros' => ['nullable', 'date'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'string', 'in:ATIVO,AFASTADO,FERIAS,INATIVO'],
            'user_id' => ['nullable', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.unique' => 'Já existe outro motorista cadastrado com este CPF.',
            'categoria_cnh.in' => 'Para transporte escolar a CNH deve ser categoria D, AD ou AE (CONTRAN).',
            'validade_cnh.required' => 'A data de validade da CNH é obrigatória para o radar preventivo.',
        ];
    }
}
