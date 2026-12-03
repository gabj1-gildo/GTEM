<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class StoreUserAction
{
    public function execute(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'motorista_id' => $data['role'] === 'motorista' ? ($data['motorista_id'] ?? null) : null,
            'monitor_id' => $data['role'] === 'monitor' ? ($data['monitor_id'] ?? null) : null,
            'ativo' => $data['ativo'] ?? true,
            'cpf' => !empty($data['cpf']) ? preg_replace('/\D/', '', $data['cpf']) : null,
            'telefone' => $data['telefone'] ?? null,
        ]);
    }
}
