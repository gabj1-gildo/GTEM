<?php

namespace App\Actions\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ListAuditLogsAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $module = $request->input('module');
        $action = $request->input('action');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $userId = $request->input('user_id');

        $query = AuditLog::query()->with('user:id,name,email,role');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'ilike', "%{$search}%")
                  ->orWhere('user_name', 'ilike', "%{$search}%")
                  ->orWhere('action', 'ilike', "%{$search}%")
                  ->orWhere('ip_address', 'ilike', "%{$search}%");
            });
        }

        if (!empty($module)) {
            $query->where('module', $module);
        }

        if (!empty($action)) {
            $query->where('action', $action);
        }

        if (!empty($userId)) {
            $query->where('user_id', $userId);
        }

        if (!empty($dateFrom)) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if (!empty($dateTo)) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        // KPIs
        $totalEventos = AuditLog::count();
        $eventosHoje = AuditLog::whereDate('created_at', Carbon::today())->count();
        $totalOperadores = AuditLog::distinct('user_id')->count('user_id');

        $moduloMaisAtivo = AuditLog::select('module', DB::raw('count(*) as total'))
            ->groupBy('module')
            ->orderByDesc('total')
            ->first();

        $modules = AuditLog::distinct()->pluck('module')->filter()->values();
        $actions = AuditLog::distinct()->pluck('action')->filter()->values();
        $users = User::select('id', 'name', 'role')->orderBy('name')->get();

        return [
            'logs' => $logs,
            'filters' => [
                'search' => $search,
                'module' => $module,
                'action' => $action,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'user_id' => $userId,
            ],
            'stats' => [
                'total_eventos' => $totalEventos,
                'eventos_hoje' => $eventosHoje,
                'total_operadores' => $totalOperadores,
                'modulo_mais_ativo' => $moduloMaisAtivo ? $moduloMaisAtivo->module : 'Nenhum',
            ],
            'options' => [
                'modules' => $modules,
                'actions' => $actions,
                'users' => $users,
            ],
        ];
    }
}
