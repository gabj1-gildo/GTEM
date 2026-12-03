<?php

namespace App\Actions\User;

use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateInvitationAction
{
    public function execute(array $data, int $invitedById): UserInvitation
    {
        $email = strtolower(trim($data['email']));

        // Verifica se já existe usuário com esse e-mail
        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Já existe um operador cadastrado com este endereço de e-mail.',
            ]);
        }

        // Remove convites pendentes anteriores para o mesmo e-mail
        UserInvitation::where('email', $email)
            ->whereNull('accepted_at')
            ->delete();

        $diasExpiracao = isset($data['dias_validade']) ? (int) $data['dias_validade'] : 7;
        if ($diasExpiracao < 1 || $diasExpiracao > 30) {
            $diasExpiracao = 7;
        }

        return UserInvitation::create([
            'email' => $email,
            'name' => !empty($data['name']) ? trim($data['name']) : null,
            'role' => $data['role'] ?? 'atendente',
            'token' => Str::random(60),
            'invited_by' => $invitedById,
            'expires_at' => now()->addDays($diasExpiracao),
        ]);
    }
}
