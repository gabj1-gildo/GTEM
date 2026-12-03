<?php

namespace App\Actions\User;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ToggleUserStatusAction
{
    public function execute(User $usuario): array
    {
        if ($usuario->id === auth()->id()) {
            return [
                'ok' => false,
                'message' => 'Você não pode inativar a sua própria conta de operador.',
            ];
        }

        if ($usuario->ativo && $usuario->role === 'admin') {
            $outrosAdminsAtivos = User::where('role', 'admin')
                ->where('ativo', true)
                ->where('id', '!=', $usuario->id)
                ->count();

            if ($outrosAdminsAtivos === 0) {
                return [
                    'ok' => false,
                    'message' => 'Não é possível inativar o único Administrador Geral ativo do sistema.',
                ];
            }
        }

        $novoStatus = !$usuario->ativo;

        $usuario->forceFill([
            'ativo' => $novoStatus,
            'remember_token' => $novoStatus ? $usuario->remember_token : null,
        ])->save();

        // Se foi inativado, derruba imediatamente todas as sessões ativas do operador
        if (!$novoStatus && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $usuario->id)->delete();
        }

        $acao = $novoStatus ? 'reativar_conta' : 'inativar_conta';
        $statusTexto = $novoStatus ? 'reativada' : 'inativada';

        AuditService::log(
            'usuarios',
            $acao,
            $usuario->id,
            "Conta do operador {$usuario->name} ({$usuario->email}) foi {$statusTexto}. Histórico de registros preservado.",
            ['ativo' => !$novoStatus],
            ['ativo' => $novoStatus]
        );

        return [
            'ok' => true,
            'ativo' => $novoStatus,
            'message' => $novoStatus
                ? "Conta de {$usuario->name} reativada com sucesso! O acesso ao sistema foi restabelecido."
                : "Conta de {$usuario->name} inativada com sucesso! O acesso foi cortado imediatamente e todos os registros históricos foram preservados.",
        ];
    }
}

