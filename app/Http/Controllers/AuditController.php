<?php

namespace App\Http\Controllers;

use App\Actions\Audit\ListAuditLogsAction;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditController extends Controller
{
    public function index(Request $request, ListAuditLogsAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Auditoria/Index', $data);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="auditoria_gtem_' . date('Y-m-d_His') . '.csv"',
        ];

        return response()->stream(function () use ($request) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8

            fputcsv($handle, ['Data/Hora', 'Operador', 'Ação', 'Módulo', 'Registro ID', 'IP', 'Descrição']);

            $query = AuditLog::query()->orderBy('created_at', 'desc');

            if ($request->filled('module')) {
                $query->where('module', $request->input('module'));
            }
            if ($request->filled('action')) {
                $query->where('action', $request->input('action'));
            }
            if ($request->filled('user_id')) {
                $query->where('user_id', $request->input('user_id'));
            }
            if ($request->filled('date_from')) {
                $query->whereDate('created_at', '>=', $request->input('date_from'));
            }
            if ($request->filled('date_to')) {
                $query->whereDate('created_at', '<=', $request->input('date_to'));
            }

            $query->chunk(200, function ($logs) use ($handle) {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        $log->created_at?->format('d/m/Y H:i:s'),
                        $log->user_name,
                        $log->action,
                        $log->module,
                        $log->record_id,
                        $log->ip_address,
                        $log->description,
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }
}
