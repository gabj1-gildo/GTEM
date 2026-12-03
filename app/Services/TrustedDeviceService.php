<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Cookie;

class TrustedDeviceService
{
    /**
     * Gera a impressão digital criptográfica do hash da senha atual do usuário.
     * Se a senha for alterada, todos os cookies emitidos anteriormente tornam-se inválidos.
     */
    public function passwordFingerprint(User $user): string
    {
        return hash_hmac('sha256', (string) $user->password, (string) config('app.key'));
    }

    /**
     * Gera o payload JSON criptografado para dispositivo confiável.
     */
    public function generateToken(User $user, ?int $days = null): string
    {
        $ttlDays = $days ?? (int) config('gtem.two_factor_trusted_device_days', 30);

        $payload = [
            'user_id' => (int) $user->id,
            'pwd_fingerprint' => $this->passwordFingerprint($user),
            'expires_at' => now()->addDays(max(1, $ttlDays))->getTimestamp(),
        ];

        return Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR));
    }

    /**
     * Valida um token criptografado de dispositivo confiável contra o usuário informado.
     */
    public function validateToken(?string $token, User $user): bool
    {
        if (! is_string($token) || trim($token) === '') {
            return false;
        }

        try {
            $json = Crypt::decryptString($token);
            $payload = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return false;
        }

        if (
            ! is_array($payload)
            || ! isset($payload['user_id'], $payload['pwd_fingerprint'], $payload['expires_at'])
        ) {
            return false;
        }

        if ((int) $payload['user_id'] !== (int) $user->id) {
            return false;
        }

        if ((int) $payload['expires_at'] <= now()->getTimestamp()) {
            return false;
        }

        return hash_equals($this->passwordFingerprint($user), (string) $payload['pwd_fingerprint']);
    }

    /**
     * Constrói o cookie HttpOnly + SameSite=Lax para anexar à resposta HTTP.
     */
    public function makeCookie(User $user, ?int $days = null): Cookie
    {
        $ttlDays = $days ?? (int) config('gtem.two_factor_trusted_device_days', 30);
        $cookieName = (string) config('gtem.two_factor_trusted_cookie', 'gtem_trusted_device');

        return cookie(
            name: $cookieName,
            value: $this->generateToken($user, $ttlDays),
            minutes: max(1, $ttlDays) * 24 * 60,
            path: (string) config('session.path', '/'),
            domain: config('session.domain'),
            secure: (bool) config('session.secure', false),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );
    }

    /**
     * Verifica se a requisição atual apresenta um cookie válido de dispositivo confiável para o usuário.
     */
    public function isTrustedRequest(Request $request, User $user): bool
    {
        $cookieName = (string) config('gtem.two_factor_trusted_cookie', 'gtem_trusted_device');
        $cookieValue = $request->cookie($cookieName);

        if (! is_string($cookieValue) || $cookieValue === '') {
            return false;
        }

        return $this->validateToken($cookieValue, $user);
    }

    /**
     * Verifica se o papel do usuário está na política de obrigatoriedade de 2FA.
     */
    public function isRoleRequired(User $user): bool
    {
        $requiredRoles = config('gtem.two_factor_required_roles', []);

        return in_array(strtolower((string) $user->role), $requiredRoles, true);
    }

    /**
     * Determina se o desafio 2FA OTP deve ser exigido no login atual.
     */
    public function shouldChallenge(User $user, Request $request): bool
    {
        if (! $user->two_factor_enabled) {
            return false;
        }

        if (! $this->isRoleRequired($user)) {
            return false;
        }

        return ! $this->isTrustedRequest($request, $user);
    }

    /**
     * Registra auditoria quando o 2FA habilitado no usuário é dispensado por dispositivo confiável ou política de papel.
     */
    public function logBypassIfApplicable(User $user, Request $request): void
    {
        if (! $user->two_factor_enabled) {
            return;
        }

        try {
            if (! $this->isRoleRequired($user)) {
                AuditService::log(
                    'Autenticação',
                    '2fa_role_policy_bypass',
                    $user->id,
                    "Desafio 2FA dispensado pela política de papel ({$user->role}) no login de {$user->email}."
                );

                return;
            }

            if ($this->isTrustedRequest($request, $user)) {
                AuditService::log(
                    'Autenticação',
                    '2fa_trusted_device_bypass',
                    $user->id,
                    "Desafio 2FA dispensado por dispositivo confiável válido no login de {$user->email}."
                );
            }
        } catch (\Throwable) {
            // Preserva fluxo de login caso auditoria falhe
        }
    }

    /**
     * Registra auditoria quando um novo dispositivo confiável é autorizado após validação OTP.
     */
    public function logTrustedDeviceIssued(User $user): void
    {
        try {
            $days = (int) config('gtem.two_factor_trusted_device_days', 30);
            AuditService::log(
                'Autenticação',
                '2fa_trusted_device_issued',
                $user->id,
                "Dispositivo confiável registrado por {$days} dias para {$user->email}."
            );
        } catch (\Throwable) {
            // Preserva fluxo de login caso auditoria falhe
        }
    }
}
