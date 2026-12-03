<?php

namespace App\Http\Controllers;

use App\Actions\Report\ExportReportCsvAction;
use App\Actions\Report\GetReportsIndexDataAction;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, GetReportsIndexDataAction $action): Response
    {
        return Inertia::render('Reports/Index', $action->execute($request));
    }

    public function exportCsv(Request $request, ExportReportCsvAction $action): StreamedResponse
    {
        $defaultTipo = $request->user()?->role === 'gestor_frota' ? 'manutencoes' : 'sete';

        return $action->execute($request->input('tipo', $defaultTipo), $request);
    }
}
