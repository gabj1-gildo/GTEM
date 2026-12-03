<?php

namespace App\Actions\User;

use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AcceptInvitationAction
{
    public function execute(string $token, array $data): User
    {
        $invitation = UserInvitation::where('token', $token)->first();

        if (!$invitation || !$invitation->isValid()) {
            throw ValidationException::withMessages([
                'token' => 'Este convite é inválido, já foi utilizado ou expirou. Solicite um novo convite ao administrador.',
            ]);
        }

        // Verifica se entre o envio e o aceite alguém cadastrou esse e-mail
        if (User::where('email', $invitation->email)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Já existe um usuário com este e-mail no sistema.',
            ]);
        }

        $user = User::create([
            'name' => trim($data['name']),
            'email' => $invitation->email,
            'role' => $invitation->role,
            'cpf' => !empty($data['cpf']) ? preg_replace('/\D/', '', $data['cpf']) : null,
            'telefone' => $data['telefone'] ?? null,
            'password' => Hash::make($data['password']),
            'ativo' => true,
        ]);

        $invitation->update([
            'accepted_at' => now(),
        ]);

        Auth::login($user);

        return $user;
    }
}
