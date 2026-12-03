<?php

namespace App\Http\Requests\Abastecimento;

use App\Models\Veiculo;
use Illuminate\Foundation\Http\FormRequest;

class StoreAbastecimentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'veiculo_id' => ['required', 'exists:veiculos,id'],
            'motorista_id' => ['nullable', 'exists:motoristas,id'],
            'data_abastecimento' => ['required', 'date'],
            'hora_abastecimento' => ['nullable'],
            'hodometro_km' => ['required', 'integer', 'min:0'],
            'tipo_combustivel' => ['required', 'string', 'in:DIESEL_S10,DIESEL_S500,GASOLINA_COMUM,GASOLINA_ADITIVADA,ETANOL,ARLA_32'],
            'quantidade_litros' => ['required', 'numeric', 'min:0.01'],
            'valor_unitario' => ['required', 'numeric', 'min:0.001'],
            'valor_total' => ['nullable', 'numeric', 'min:0.01'],
            'posto_combustivel' => ['required', 'string', 'max:150'],
            'numero_requisicao' => ['nullable', 'string', 'max:50'],
            'cupom_fiscal' => ['nullable', 'string', 'max:50'],
            'tanque_cheio' => ['required', 'boolean'],
            'observacoes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $veiculoId = $this->input('veiculo_id');
            $litros = (float) $this->input('quantidade_litros');
            $tipoCombustivel = $this->input('tipo_combustivel');

            if ($veiculoId && $litros > 0) {
                $veiculo = Veiculo::find($veiculoId);
                if ($veiculo && $veiculo->capacidade_tanque && $tipoCombustivel !== 'ARLA_32') {
                    $limiteMaximo = round($veiculo->capacidade_tanque * 1.05, 2);

                    if ($litros > $limiteMaximo) {
                        $validator->errors()->add(
                            'quantidade_litros',
                            "Alerta Anti-Fraude: A quantidade informada ({$litros} L) excede a capacidade física do tanque do veículo {$veiculo->placa} ({$veiculo->capacidade_tanque} L + 5% bocal = {$limiteMaximo} L). Operação bloqueada para prevenir desvios e adulterações."
                        );
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'veiculo_id.required' => 'Selecione o veículo abastecido.',
            'data_abastecimento.required' => 'Informe a data do abastecimento.',
            'hodometro_km.required' => 'Informe o KM atual registrado no hodômetro.',
            'tipo_combustivel.required' => 'Selecione o tipo de combustível.',
            'quantidade_litros.required' => 'Informe a quantidade em litros.',
            'valor_unitario.required' => 'Informe o valor do litro.',
            'posto_combustivel.required' => 'Informe o nome do posto credenciado.',
        ];
    }
}
