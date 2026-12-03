<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * Registra uma ação com fotografia (snapshot) de antes e depois.
     */
    public static function log(
        string $module,
        string $action,
        ?int $recordId,
        string $description,
        ?array $snapshotBefore = null,
        ?array $snapshotAfter = null
    ): AuditLog {
        $user = Auth::user();

        return AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Sistema / Visitante',
            'module' => $module,
            'action' => $action,
            'record_id' => $recordId,
            'description' => $description,
            'snapshot_before' => $snapshotBefore,
            'snapshot_after' => $snapshotAfter,
            'ip_address' => Request::ip(),
        ]);
    }
}
