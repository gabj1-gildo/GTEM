<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Http\Request;

class ListUsersAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $role = $request->input('role');
        $status = $request->input('status');

        $query = User::with(['motorista:id,nome,cpf', 'monitor:id,nome']);

        if (!empty($search)) {
            $cleanedDigits = preg_replace('/\D/', '', $search);
            $query->where(function ($q) use ($search, $cleanedDigits) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('email', 'ilike', "%{$search}%")
                  ->orWhere('cpf', 'ilike', "%{$search}%");

                if (!empty($cleanedDigits) && strlen($cleanedDigits) >= 3) {
                    $q->orWhere('cpf', 'ilike', "%{$cleanedDigits}%");
                }
            });
        }

        if (!empty($role)) {
            $query->where('role', $role);
        }

        if ($status === 'ativo') {
            $query->where('ativo', true);
        } elseif ($status === 'inativo') {
            $query->where('ativo', false);
        }

        $users = $query->orderByDesc('ativo')->orderBy('name')->paginate(15)->withQueryString();

        // Mapeamento de sessões ativas e presença online em tempo real
        $nowTs = now()->getTimestamp();
        $activeThreshold = now()->subMinutes(5)->getTimestamp();
        $validSessionThreshold = now()->subMinutes((int) config('session.lifetime', 120))->getTimestamp();
        $currentUser = $request->user();
        $currentSessionId = $request->hasSession() ? $request->session()->getId() : null;

        $allSessions = \Illuminate\Support\Facades\Schema::hasTable('sessions')
            ? \Illuminate\Support\Facades\DB::table('sessions')
                ->whereNotNull('user_id')
                ->get(['id', 'user_id', 'ip_address', 'last_activity'])
            : collect();

        // Garante que a requisição atual do próprio operador já conte antes do flush final do middleware StartSession
        if ($currentUser) {
            $hasCurrentSessionRow = $currentSessionId
                && $allSessions->contains(fn ($s) => $s->id === $currentSessionId);

            if (!$hasCurrentSessionRow) {
                $allSessions->push((object) [
                    'id' => $currentSessionId ?? 'current',
                    'user_id' => $currentUser->id,
                    'ip_address' => $request->ip(),
                    'last_activity' => $nowTs,
                ]);
            } else {
                $allSessions = $allSessions->map(function ($s) use ($currentSessionId, $request, $nowTs) {
                    if ($s->id === $currentSessionId) {
                        $s->last_activity = $nowTs;
                        $s->ip_address = $request->ip() ?: $s->ip_address;
                    }
                    return $s;
                });
            }
        }

        $sessionsByUser = $allSessions->groupBy('user_id');

        // Fallback de último acesso via AuditLog caso o usuário já tenha encerrado a sessão (logout apaga a linha em sessions)
        $userIdsOnPage = $users->getCollection()->pluck('id')->all();
        $lastAuditByUser = collect();
        if (!empty($userIdsOnPage) && \Illuminate\Support\Facades\Schema::hasTable('audit_logs')) {
            $directLogs = \App\Models\AuditLog::query()
                ->whereIn('user_id', $userIdsOnPage)
                ->selectRaw('user_id as uid, MAX(created_at) as last_seen')
                ->groupBy('user_id')
                ->pluck('last_seen', 'uid');

            $authLogs = \App\Models\AuditLog::query()
                ->where('module', 'Autenticação')
                ->whereIn('record_id', $userIdsOnPage)
                ->selectRaw('record_id as uid, MAX(created_at) as last_seen')
                ->groupBy('record_id')
                ->pluck('last_seen', 'uid');

            foreach ($userIdsOnPage as $uid) {
                $t1 = $directLogs->get($uid);
                $t2 = $authLogs->get($uid);
                if ($t1 && $t2) {
                    $lastAuditByUser->put($uid, $t1 > $t2 ? $t1 : $t2);
                } elseif ($t1 || $t2) {
                    $lastAuditByUser->put($uid, $t1 ?: $t2);
                }
            }
        }

        $users->through(function ($u) use ($sessionsByUser, $activeThreshold, $validSessionThreshold, $lastAuditByUser) {
            $userSessions = $sessionsByUser->get($u->id, collect());
            $validSessions = $userSessions->filter(fn ($s) => $s->last_activity >= $validSessionThreshold);
            $latestSession = $userSessions->sortByDesc('last_activity')->first();

            $isOnline = $latestSession && $latestSession->last_activity >= $activeThreshold;
            $lastActivityAt = $latestSession
                ? \Carbon\Carbon::createFromTimestamp($latestSession->last_activity)
                : ($lastAuditByUser->has($u->id) ? \Carbon\Carbon::parse($lastAuditByUser->get($u->id)) : null);

            $u->is_online = (bool) $isOnline;
            $u->last_activity_human = $lastActivityAt ? $lastActivityAt->diffForHumans() : 'Nunca';
            $u->active_sessions_count = $validSessions->count();
            $u->ip_address = $latestSession?->ip_address ?? null;

            return $u;
        });

        $invitations = \App\Models\UserInvitation::with('invitedBy:id,name')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(fn ($inv) => [
                'id' => $inv->id,
                'email' => $inv->email,
                'name' => $inv->name,
                'role' => $inv->role,
                'token' => $inv->token,
                'url' => url("/convite/{$inv->token}"),
                'invited_by_name' => $inv->invitedBy?->name ?? 'Admin',
                'expires_at' => $inv->expires_at->format('d/m/Y H:i'),
                'is_expired' => $inv->isExpired(),
                'is_accepted' => $inv->isAccepted(),
                'status' => $inv->isAccepted() ? 'ACEITO' : ($inv->isExpired() ? 'EXPIRADO' : 'PENDENTE'),
                'created_at' => $inv->created_at->format('d/m/Y H:i'),
            ]);

        $stats = [
            'total' => User::count(),
            'ativos' => User::where('ativo', true)->count(),
            'inativos' => User::where('ativo', false)->count(),
            'online' => $sessionsByUser->filter(fn ($sess) => $sess->contains(fn ($s) => $s->last_activity >= $activeThreshold))->count(),
            'admins' => User::where('role', 'admin')->count(),
            'gestores_frota' => User::where('role', 'gestor_frota')->count(),
            'atendentes' => User::where('role', 'atendente')->count(),
            'motoristas' => User::where('role', 'motorista')->count(),
            'monitores' => User::where('role', 'monitor')->count(),
            'convites_pendentes' => \App\Models\UserInvitation::whereNull('accepted_at')->where('expires_at', '>', now())->count(),
        ];

        return [
            'users' => $users,
            'convites' => $invitations,
            'filters' => [
                'search' => $search,
                'role' => $role,
                'status' => $status,
            ],
            'stats' => $stats,
            'options' => [
                'motoristas' => \App\Models\Motorista::select('id', 'nome', 'cpf')
                    ->where('status', 'ATIVO')
                    ->orderBy('nome')
                    ->get(),
                'monitores' => \App\Models\Monitor::select('id', 'nome')
                    ->where('status', 'ATIVO')
                    ->orderBy('nome')
                    ->get(),
            ],
        ];
    }
}
