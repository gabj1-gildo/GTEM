<?php

namespace App\Http\Requests\Maintenance;

use Illuminate\Foundation\Http\FormRequest;

class RecordOilChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'veiculo_id' => ['required', 'exists:veiculos,id'],
            'data_troca' => ['required', 'date'],
            'km_atual' => ['required', 'integer', 'min:0'],
            'oficina_fornecedor' => ['required', 'string', 'max:150'],
            'filtro_ar_trocado' => ['nullable', 'boolean'],
            'filtro_combustivel_trocado' => ['nullable', 'boolean'],
            'filtro_oleo_trocado' => ['nullable', 'boolean'],
            'oleo_cambio_trocado' => ['nullable', 'boolean'],
            'valor_total' => ['nullable', 'numeric', 'min:0'],
            'observacoes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
