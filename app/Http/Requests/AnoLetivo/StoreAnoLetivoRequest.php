<?php

namespace App\Http\Requests\AnoLetivo;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnoLetivoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ano' => ['required', 'integer', 'min:2020', 'max:2050', 'unique:anos_letivos,ano'],
            'nome' => ['required', 'string', 'max:100'],
            'data_inicio' => ['required', 'date'],
            'data_fim' => ['required', 'date', 'after_or_equal:data_inicio'],
            'dias_letivos' => ['required', 'integer', 'min:1', 'max:365'],
            'status' => ['required', 'string', 'in:PLANEJAMENTO,ABERTO,ENCERRADO'],
            'ativo' => ['nullable', 'boolean'],
            'permite_rematricula' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'ano.required' => 'O ano é obrigatório.',
            'ano.unique' => 'Este ano letivo já está cadastrado no sistema.',
            'nome.required' => 'O nome descritivo do ano letivo é obrigatório.',
            'data_inicio.required' => 'A data de início das aulas é obrigatória.',
            'data_fim.required' => 'A data de término das aulas é obrigatória.',
            'data_fim.after_or_equal' => 'A data de término deve ser posterior ou igual à data de início.',
            'dias_letivos.required' => 'O número de dias letivos é obrigatório.',
            'status.required' => 'O status operacional é obrigatório.',
        ];
    }
}
