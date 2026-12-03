<?php

namespace App\Http\Requests\Bairro;

use Illuminate\Foundation\Http\FormRequest;

class StoreBairroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120', 'unique:bairros_comunidades,nome'],
            'zona' => ['required', 'string', 'in:URBANA,RURAL'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'O nome da comunidade ou bairro é obrigatório.',
            'nome.unique' => 'Já existe um bairro ou comunidade cadastrado com este nome.',
            'zona.required' => 'A zona territorial (Urbana ou Rural) é obrigatória.',
            'zona.in' => 'A zona selecionada deve ser Urbana ou Rural.',
        ];
    }
}
