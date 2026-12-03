<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InactivateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'motivo' => [
                'required',
                'string',
                Rule::in(['DESISTENTE', 'TRANSFERIDO', 'CANCELADO_15_FALTAS', 'INATIVO']),
            ],
            'justificativa' => ['nullable', 'string', 'max:500'],
            'excluir_cadastro' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'O motivo da inativação/cancelamento é obrigatório.',
            'motivo.in' => 'O motivo selecionado é inválido.',
        ];
    }
}
