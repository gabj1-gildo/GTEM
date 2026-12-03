<?php

namespace App\Http\Requests\Maintenance;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'veiculo_id' => ['required', 'exists:veiculos,id'],
            'numero_ordem' => ['nullable', 'string', 'max:50'],
            'servico_executado' => ['required', 'string'],
            'tipo_manutencao' => ['required', 'string', 'in:PREVENTIVA,CORRETIVA'],
            'oficina_fornecedor' => ['required', 'string', 'max:150'],
            'data_servico' => ['required', 'date'],
            'km_momento' => ['nullable', 'integer', 'min:0'],
            'valor_pecas' => ['nullable', 'numeric', 'min:0'],
            'valor_servicos' => ['nullable', 'numeric', 'min:0'],
            'valor_total' => ['required', 'numeric', 'min:0'],
            'observacoes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'veiculo_id.required' => 'Selecione o veículo atendido.',
            'servico_executado.required' => 'Descreva as peças e serviços executados.',
            'tipo_manutencao.required' => 'Informe se a manutenção é preventiva ou corretiva.',
            'oficina_fornecedor.required' => 'Informe a oficina ou prestador de serviço.',
            'valor_total.required' => 'Informe o valor total da ordem de manutenção.',
        ];
    }
}
