<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->route('usuario')?->id ?? $this->input('id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'string', Rule::in(['admin', 'gestor_frota', 'atendente', 'motorista', 'monitor'])],
            'motorista_id' => ['nullable', 'exists:motoristas,id'],
            'monitor_id' => ['nullable', 'exists:monitores,id'],
            'ativo' => ['sometimes', 'boolean'],
            'cpf' => ['nullable', 'string', 'max:18'],
            'telefone' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'O nome do usuário é obrigatório.',
            'email.required' => 'O e-mail institucional é obrigatório.',
            'email.unique' => 'Este e-mail já está em uso por outro operador.',
            'password.min' => 'A senha deve conter no mínimo 8 caracteres.',
            'password.confirmed' => 'A confirmação de senha não confere.',
            'role.required' => 'Selecione o perfil de permissão do usuário.',
        ];
    }
}
