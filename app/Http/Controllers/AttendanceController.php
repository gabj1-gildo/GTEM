<?php

namespace App\Http\Controllers;

use App\Actions\Attendance\GetDailyRosterAction;
use App\Actions\Attendance\RecordAttendanceAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function index(Request $request, GetDailyRosterAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('Attendance/Index', $data);
    }

    public function store(Request $request, RecordAttendanceAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'data' => ['required', 'date'],
            'linha_id' => ['required', 'exists:linhas,id'],
            'presencas' => ['required', 'array'],
            'presencas.*.matricula_id' => ['required', 'exists:matriculas_transporte,id'],
            'presencas.*.presente' => ['required', 'boolean'],
            'presencas.*.justificativa' => ['nullable', 'string', 'max:255'],
        ]);

        $linkedLinhaIds = $request->user()?->getLinkedLinhaIds();
        if ($linkedLinhaIds !== null && !in_array((int) $validated['linha_id'], $linkedLinhaIds)) {
            abort(403, 'Acesso não autorizado: você não possui permissão para registrar chamada nesta rota.');
        }

        $result = $action->execute($validated);

        $msg = "Frequência de {$result['total_registrados']} passageiros registrada com sucesso!";
        if (!empty($result['evasoes'])) {
            $msg .= " Atenção: " . count($result['evasoes']) . " vaga(s) cancelada(s) por 15 faltas consecutivas (RN-03).";
        }
        if (!empty($result['remanejamentos'])) {
            $msg .= " " . count($result['remanejamentos']) . " aluno(s) promovido(s) da fila de espera!";
        }

        return redirect()->route('frequencia.index', [
            'data' => $validated['data'],
            'linha_id' => $validated['linha_id'],
        ])->with('success', $msg);
    }
}
