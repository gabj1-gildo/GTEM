<?php

namespace App\Http\Requests\Bairro;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBairroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $bairroId = $this->route('bairro') instanceof \App\Models\BairroComunidade
            ? $this->route('bairro')->id
            : $this->route('bairro');

        return [
            'nome' => [
                'required',
                'string',
                'max:120',
                Rule::unique('bairros_comunidades', 'nome')->ignore($bairroId),
            ],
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
