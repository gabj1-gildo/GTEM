<?php

namespace App\Http\Requests\School;

use Illuminate\Foundation\Http\FormRequest;

class StoreEscolaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'codigo_inep' => ['nullable', 'string', 'max:20', 'unique:escolas,codigo_inep'],
            'rede' => ['required', 'string', 'in:MUNICIPAL,ESTADUAL,FEDERAL,PRIVADA'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'turnos_disponiveis' => ['required', 'array', 'min:1'],
            'turnos_disponiveis.*' => ['string', 'in:MANHA,TARDE,INTEGRAL,NOITE'],
            'series_disponiveis' => ['nullable', 'array'],
            'series_disponiveis.*' => ['string', 'max:50'],
            'status' => ['required', 'string', 'in:ATIVA,INATIVA'],
        ];
    }
}
