<?php

namespace App\Actions\Student;

use App\Models\Aluno;
use App\Models\AuditLog;
use App\Models\MatriculaTransporte;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UploadSignedTermAction
{
    public function execute(Aluno $aluno, UploadedFile $file, ?int $matriculaId = null): MatriculaTransporte
    {
        $matricula = $matriculaId
            ? MatriculaTransporte::where('aluno_id', $aluno->id)->find($matriculaId)
            : ($aluno->matriculaAtiva ?? $aluno->matriculasTransporte()->first());

        if (!$matricula) {
            throw ValidationException::withMessages([
                'termo_assinado' => 'O estudante não possui matrícula registrada para vincular o termo assinado.',
            ]);
        }

        $beforePath = $matricula->termo_assinado_path;

        if ($beforePath && Storage::disk('public')->exists($beforePath)) {
            Storage::disk('public')->delete($beforePath);
        }

        $anoLetivo = $matricula->ano_letivo ?: date('Y');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $filename = sprintf('termo_assinado_aluno_%d_mat_%d_%s.%s', $aluno->id, $matricula->id, date('Ymd_His'), $ext);

        $storedPath = $file->storeAs("termos_assinados/{$anoLetivo}", $filename, 'public');

        $matricula->update([
            'termo_assinado_path' => $storedPath,
            'termo_assinado_em' => now(),
            'termo_recebido_por_user_id' => Auth::id(),
        ]);

        $user = Auth::user();
        AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Servidor SEMED',
            'action' => 'ANEXAR_TERMO_ASSINADO',
            'module' => 'ESTUDANTES',
            'record_id' => $matricula->id,
            'description' => "Termo de matrícula assinado anexado para o estudante {$aluno->nome} (Termo nº {$matricula->numero_termo_anual}).",
            'snapshot_before' => ['termo_assinado_path' => $beforePath],
            'snapshot_after' => [
                'termo_assinado_path' => $storedPath,
                'termo_assinado_em' => $matricula->termo_assinado_em?->toDateTimeString(),
            ],
            'ip_address' => request()->ip(),
        ]);

        return $matricula;
    }
}

