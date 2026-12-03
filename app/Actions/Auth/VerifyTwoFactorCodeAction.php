<?php

namespace App\Actions\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class VerifyTwoFactorCodeAction
{
    /**
     * Valida o código de dois fatores (2FA) fornecido pelo operador.
     *
     * @throws ValidationException
     */
    public function execute(User $user, string $code, string $ipAddress = '127.0.0.1'): bool
    {
        $cleanCode = preg_replace('/\D/', '', $code);

        // 1. Verifica se há código emitido
        if (empty($user->two_factor_code)) {
            throw ValidationException::withMessages([
                'code' => 'Nenhum código pendente para esta conta. Solicite um novo código de acesso.',
            ]);
        }

        // 2. Verifica se o código expirou (10 minutos)
        if ($user->two_factor_expires_at && now()->isAfter($user->two_factor_expires_at)) {
            $user->forceFill([
                'two_factor_code' => null,
                'two_factor_expires_at' => null,
            ])->save();

            throw ValidationException::withMessages([
                'code' => 'O código de verificação expirou. Clique em "Reenviar Código" para receber um novo.',
            ]);
        }

        // 3. Proteção contra força bruta (máximo de 5 tentativas)
        if ($user->two_factor_attempts >= 5) {
            $user->forceFill([
                'two_factor_code' => null,
                'two_factor_expires_at' => null,
                'two_factor_attempts' => 0,
            ])->save();

            throw ValidationException::withMessages([
                'code' => 'Limite de tentativas incorretas excedido por segurança. Solicite um novo código de acesso.',
            ]);
        }

        // 4. Compara o código digitado
        if ($user->two_factor_code !== $cleanCode) {
            $user->increment('two_factor_attempts');

            $restantes = 5 - $user->two_factor_attempts;
            $msg = $restantes > 0
                ? "Código de verificação incorreto. Você ainda tem {$restantes} " . ($restantes === 1 ? 'tentativa' : 'tentativas') . '.'
                : 'Código de verificação incorreto. Limite de tentativas excedido.';

            throw ValidationException::withMessages([
                'code' => $msg,
            ]);
        }

        // 5. Sucesso: Consome o código e zera tentativas
        $user->forceFill([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
            'two_factor_attempts' => 0,
        ])->save();

        // 6. Registro de auditoria
        try {
            AuditLog::create([
                'user_name' => $user->name,
                'action' => '2fa_login_success',
                'module' => 'Autenticação',
                'record_id' => $user->id,
                'description' => "Autenticação em dois fatores (2FA) concluída com sucesso para {$user->email}",
                'ip_address' => $ipAddress,
            ]);
        } catch (\Throwable $e) {
            // Continua fluxo se log falhar
        }

        return true;
    }
}

