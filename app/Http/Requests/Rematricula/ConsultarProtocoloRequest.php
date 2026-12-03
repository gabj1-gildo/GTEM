<?php

namespace App\Http\Requests\Rematricula;

use Illuminate\Foundation\Http\FormRequest;

class ConsultarProtocoloRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'protocolo' => ['required', 'string', 'max:50'],
            'cpf_responsavel' => ['required', 'string', 'max:18'],
        ];
    }

    public function messages(): array
    {
        return [
            'protocolo.required' => 'Informe o número do protocolo oficial (Ex: GTEM-0001/2026-R).',
            'cpf_responsavel.required' => 'Informe o CPF do responsável legal para validação de segurança.',
        ];
    }
}
