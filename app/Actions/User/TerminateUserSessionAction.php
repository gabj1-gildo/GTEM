<?php

namespace App\Actions\User;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TerminateUserSessionAction
{
    /**
     * Encerra remotamente todas as sessões ativas do operador especificado.
     *
     * @return array{ok: bool, is_self: bool, message: string}
     */
    public function execute(User $usuario): array
    {
        $currentUser = Auth::user();

        // Contagem de sessões ativas antes de excluir
        $sessions = DB::table('sessions')->where('user_id', $usuario->id)->get(['id']);
        $sessionCount = $sessions->count();

        if ($sessionCount === 0) {
            return [
                'ok' => false,
                'is_self' => false,
                'message' => "O operador {$usuario->name} não possui sessões ativas registradas no momento.",
            ];
        }

        // Destrói também no handler nativo (caso driver seja file/redis) e exclui da tabela sessions
        $handler = session()->getHandler();
        foreach ($sessions as $sess) {
            $handler->destroy($sess->id);
        }
        DB::table('sessions')->where('user_id', $usuario->id)->delete();

        // Limpa o token de 'lembrar-me' para forçar novo login com credenciais
        $usuario->forceFill(['remember_token' => null])->save();

        // Registro em auditoria institucional
        AuditLog::create([
            'user_id' => $currentUser?->id,
            'user_name' => $currentUser?->name ?? 'Administrador',
            'action' => 'ENCERRAR_SESSAO',
            'module' => 'USUARIOS',
            'record_id' => $usuario->id,
            'description' => "Encerramento forçado de {$sessionCount} sessão(ões) ativa(s) do operador {$usuario->name} ({$usuario->email}).",
            'snapshot_before' => [
                'operador_id' => $usuario->id,
                'operador_nome' => $usuario->name,
                'operador_email' => $usuario->email,
                'sessoes_desconectadas' => $sessionCount,
            ],
            'snapshot_after' => null,
            'ip_address' => request()->ip(),
        ]);

        $isSelf = $currentUser && $currentUser->id === $usuario->id;
        if ($isSelf) {
            Auth::guard('web')->logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }

        return [
            'ok' => true,
            'is_self' => $isSelf,
            'message' => "A sessão do operador {$usuario->name} foi encerrada com sucesso! O acesso foi desconectado.",
        ];
    }
}
