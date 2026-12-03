<?php

namespace App\Http\Requests\Escala;

use Illuminate\Foundation\Http\FormRequest;

class GeneratePlanningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tipo_planejamento' => ['required', 'string', 'in:MENSAL,ANUAL,PERIODO'],
            'mes' => ['nullable', 'integer', 'min:1', 'max:12'],
            'ano' => ['required', 'integer', 'min:2020', 'max:2035'],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date'],
            'linhas_ids' => ['nullable', 'array'],
            'linhas_ids.*' => ['exists:linhas,id'],
            'pular_finais_semana' => ['boolean'],
            'incluir_sabados_letivos' => ['boolean'],
            'substituir_automaticamente' => ['boolean'],
            'monitor_modo' => ['nullable', 'string', 'in:MANTER_TITULAR,ESPECIFICO,SEM_MONITOR'],
            'monitor_id' => ['nullable', 'exists:monitores,id'],
        ];
    }
}
