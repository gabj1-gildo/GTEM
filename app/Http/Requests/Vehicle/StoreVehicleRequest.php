<?php

namespace App\Http\Requests\Vehicle;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'placa' => ['required', 'string', 'max:10', 'unique:veiculos,placa'],
            'modelo' => ['required', 'string', 'max:80'],
            'marca' => ['required', 'string', 'max:50'],
            'ano_fabricacao' => ['required', 'integer', 'min:1990', 'max:' . (date('Y') + 1)],
            'tipo' => ['required', 'string', Rule::in(['ONIBUS', 'MICROONIBUS', 'VAN', 'PASSEIO', 'CAMINHAO', 'MOTO'])],
            'capacidade_passageiros' => ['required', 'integer', 'min:0', 'max:120'],
            'capacidade_tanque' => ['required', 'integer', 'min:5', 'max:1500'],
            'frota' => ['required', 'string', Rule::in(['PROPRIA', 'TERCEIRIZADA'])],
            'km_inicial' => ['required', 'integer', 'min:0'],
            'km_atual' => ['nullable', 'integer', 'min:0'],
            'intervalo_km_troca_oleo' => ['required', 'integer', 'min:1000', 'max:50000'],
            'intervalo_meses_troca_oleo' => ['required', 'integer', 'min:1', 'max:36'],
            'status' => ['required', 'string', Rule::in(['OPERACIONAL', 'MANUTENCAO', 'INATIVO'])],
            'e_contas' => ['nullable', 'string', 'max:30'],
            'renavam' => ['nullable', 'string', 'max:20'],
            'chassi' => ['nullable', 'string', 'max:30'],
            'cor' => ['nullable', 'string', 'max:30'],
            'seguro_ativo' => ['nullable', 'boolean'],
            'seguradora' => ['nullable', 'string', 'max:100'],
            'apolice_seguro' => ['nullable', 'string', 'max:80'],
            'vencimento_seguro' => ['nullable', 'date'],
            'autorizado_viagem' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'placa.required' => 'A placa do veículo é obrigatória.',
            'placa.unique' => 'Já existe um veículo cadastrado com esta placa.',
            'modelo.required' => 'O modelo do veículo é obrigatório.',
            'marca.required' => 'A marca do veículo é obrigatória.',
            'ano_fabricacao.required' => 'O ano de fabricação é obrigatório.',
            'tipo.required' => 'Selecione o tipo do veículo.',
            'capacidade_passageiros.required' => 'Informe a capacidade de passageiros.',
            'capacidade_tanque.required' => 'Informe a capacidade do tanque em litros para controle anti-fraude.',
        ];
    }
}
