<?php

namespace App\Http\Requests\Rematricula;

use Illuminate\Foundation\Http\FormRequest;

class EnviarRematriculaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'responsavel_id' => ['required', 'exists:responsaveis,id'],
            'telefone_principal' => ['required', 'string', 'max:20'],
            'endereco_residencial' => ['required', 'string', 'max:255'],
            'bairro_comunidade' => ['required', 'string', 'max:100'],
            'observacoes' => ['nullable', 'string', 'max:500'],
            'filhos' => ['required', 'array', 'min:1'],
            'filhos.*.aluno_id' => ['required', 'exists:alunos,id'],
            'filhos.*.escola_id' => ['required', 'exists:escolas,id'],
            'filhos.*.linha_id' => ['nullable', 'exists:linhas,id'],
            'filhos.*.turno' => ['required', 'string', 'in:MANHA,TARDE,INTEGRAL'],
            'filhos.*.serie' => ['nullable', 'string', 'max:50'],
            'filhos.*.selecionado' => ['required', 'boolean'],
        ];
    }
}
