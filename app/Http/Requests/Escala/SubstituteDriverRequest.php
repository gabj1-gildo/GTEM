<?php

namespace App\Http\Requests\Escala;

use Illuminate\Foundation\Http\FormRequest;

class SubstituteDriverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'escala_id' => ['nullable', 'exists:escalas,id'],
            'linha_id' => ['nullable', 'exists:linhas,id'],
            'novo_motorista_id' => ['required', 'exists:motoristas,id'],
            'monitor_id' => ['nullable', 'exists:monitores,id'],
            'remover_monitor' => ['nullable', 'boolean'],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'turno' => ['nullable', 'string', 'in:MANHA,TARDE,NOITE,INTEGRAL'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ];
    }
}
