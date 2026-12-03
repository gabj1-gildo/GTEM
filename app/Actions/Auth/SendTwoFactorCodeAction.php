<?php

namespace App\Actions\Auth;

use App\Mail\TwoFactorCodeMail;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendTwoFactorCodeAction
{
    public function execute(User $user, string $ipAddress = '127.0.0.1'): string
    {
        // 1. Gera código OTP numérico aleatório de 6 dígitos
        $code = sprintf('%06d', random_int(100000, 999999));

        // 2. Persiste código com validade estrita de 10 minutos
        $user->forceFill([
            'two_factor_code' => $code,
            'two_factor_expires_at' => now()->addMinutes(10),
            'two_factor_attempts' => 0,
        ])->save();

        // 3. Dispara e-mail utilizando a abstração Mail do Laravel (agnóstico ao provedor SMTP/Resend)
        try {
            Mail::to($user->email)->send(new TwoFactorCodeMail(
                code: $code,
                userName: $user->name,
                userEmail: $user->email,
                ipAddress: $ipAddress,
                validMinutes: 10,
            ));
        } catch (\Throwable $e) {
            Log::error("Falha ao enviar e-mail de 2FA para {$user->email}: " . $e->getMessage());
        }

        // 4. Registra auditoria para conformidade
        try {
            AuditLog::create([
                'user_name' => $user->name,
                'action' => '2fa_code_dispatched',
                'module' => 'Autenticação',
                'record_id' => $user->id,
                'description' => "Código de autenticação em dois fatores (2FA) despachado para {$user->email}",
                'ip_address' => $ipAddress,
            ]);
        } catch (\Throwable $e) {
            // Continua fluxo se log falhar
        }

        return $code;
    }
}

