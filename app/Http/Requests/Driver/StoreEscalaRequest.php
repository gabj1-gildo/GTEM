<?php

namespace App\Http\Requests\Driver;

use Illuminate\Foundation\Http\FormRequest;

class StoreEscalaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'date'],
            'linha_id' => ['required', 'exists:linhas,id'],
            'veiculo_id' => ['required', 'exists:veiculos,id'],
            'motorista_id' => ['required', 'exists:motoristas,id'],
            'monitor_id' => ['nullable', 'exists:monitores,id'],
            'turno' => ['required', 'string', 'in:MANHA,TARDE,INTEGRAL'],
            'tipo_dia' => ['required', 'string', 'in:DIA_UTIL,SABADO_LETIVO,EVENTO'],
            'observacoes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'linha_id.required' => 'Selecione a linha de transporte escolar.',
            'veiculo_id.required' => 'Selecione o veículo alocado.',
            'motorista_id.required' => 'Selecione o motorista para a escala.',
            'turno.required' => 'Informe o turno da escala.',
        ];
    }
}
