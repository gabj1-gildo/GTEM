<?php

namespace App\Http\Requests\Route;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRouteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $linhaId = $this->route('linha')?->id ?? $this->route('linha');

        return [
            'nome' => ['required', 'string', 'max:100', Rule::unique('linhas', 'nome')->ignore($linhaId)],
            'tipo_itinerario' => ['required', 'string', 'in:RURAL,URBANO'],
            'turno' => ['required', 'string', 'in:MANHA,TARDE,NOITE,INTEGRAL'],
            'km_estimada' => ['nullable', 'numeric', 'min:0'],
            'veiculo_id' => [
                'nullable',
                'exists:veiculos,id',
                Rule::unique('linhas', 'veiculo_id')
                    ->where(function ($query) {
                        return $query->where('turno', $this->input('turno'))->whereNull('deleted_at');
                    })
                    ->ignore($linhaId),
            ],
            'motorista_titular_id' => ['nullable', 'exists:motoristas,id'],
            'itinerario_fazendas_pontos' => ['nullable', 'string'],
            'observacoes' => ['nullable', 'string'],
            'bairros' => ['nullable', 'array'],
            'bairros.*.bairro_id' => ['required_with:bairros', 'exists:bairros_comunidades,id'],
            'bairros.*.sentido' => ['nullable', 'string', 'in:IDA,VOLTA,AMBOS'],
            'escolas' => ['nullable', 'array'],
            'escolas.*' => ['exists:escolas,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome da linha/itinerário é obrigatório.',
            'nome.unique' => 'Já existe uma rota cadastrada com este nome.',
            'tipo_itinerario.required' => 'Selecione o tipo de itinerário (Rural ou Urbano).',
            'turno.required' => 'Informe o turno de operação da rota (Manhã, Tarde ou Noite).',
            'veiculo_id.unique' => 'Este veículo já está alocado para outra rota ativa neste mesmo turno.',
        ];
    }
}
