<?php

namespace App\Http\Requests\Rematricula;

use Illuminate\Foundation\Http\FormRequest;

class ConsultarRematriculaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cpf' => ['required', 'string'],
            'codigo_acesso' => ['required', 'string', 'max:15'],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.required' => 'O CPF do responsável legal é obrigatório.',
            'codigo_acesso.required' => 'O código familiar (GTEM-0000) é obrigatório.',
        ];
    }
}
