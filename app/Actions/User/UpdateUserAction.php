<?php

namespace App\Actions\User;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class UpdateUserAction
{
    public function execute(User $user, array $data): User
    {
        $before = $user->only(['name', 'email', 'role', 'motorista_id', 'monitor_id', 'ativo', 'cpf', 'telefone']);

        $novoAtivo = isset($data['ativo']) ? (bool) $data['ativo'] : $user->ativo;
        if ($user->id === auth()->id()) {
            $novoAtivo = true;
        }

        $payload = [
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'role' => $data['role'],
            'motorista_id' => $data['role'] === 'motorista' ? ($data['motorista_id'] ?? null) : null,
            'monitor_id' => $data['role'] === 'monitor' ? ($data['monitor_id'] ?? null) : null,
            'ativo' => $novoAtivo,
            'cpf' => !empty($data['cpf']) ? preg_replace('/\D/', '', $data['cpf']) : null,
            'telefone' => $data['telefone'] ?? null,
        ];

        if (!empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        if (!$novoAtivo) {
            $user->forceFill(['remember_token' => null])->save();
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        }

        AuditService::log(
            'usuarios',
            'atualizar_operador',
            $user->id,
            "Cadastro do operador {$user->name} atualizado.",
            $before,
            $user->only(['name', 'email', 'role', 'ativo', 'cpf', 'telefone'])
        );

        return $user;
    }
}
