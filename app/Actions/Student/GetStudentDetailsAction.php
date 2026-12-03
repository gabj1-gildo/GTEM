<?php

namespace App\Actions\Student;

use App\Models\Aluno;

class GetStudentDetailsAction
{
    public function execute(Aluno $aluno): array
    {
        $user = auth()->user();
        if ($user && $user->isOperadorRota()) {
            abort(403, 'Acesso restrito: o prontuário administrativo completo é exclusivo da secretaria.');
        }
        $aluno->load([
            'responsavel',
            'matriculasTransporte.linha',
            'matriculasTransporte.escola',
            'matriculasTransporte.termoRecebidoPor:id,name',
            'matriculaAtiva.linha.veiculo',
            'matriculaAtiva.linha.motoristaTitular',
            'matriculaAtiva.escola',
            'matriculaAtiva.termoRecebidoPor:id,name',
            'matriculaAtiva.registrosFrequencia' => function ($q) {
                $q->latest('data')->take(30);
            },
            'filasEspera.linha',
        ]);

        // RN-09: Identificação de Irmãos (mesmo responsável)
        $irmaos = Aluno::where('responsavel_id', $aluno->responsavel_id)
            ->where('id', '!=', $aluno->id)
            ->with(['matriculaAtiva.linha', 'matriculaAtiva.escola'])
            ->get();

        $faltasConsecutivas = $aluno->matriculaAtiva?->faltas_consecutivas ?? 0;

        // Mascaramento LGPD para condutores e monitores de rota
        if ($user && $user->isOperadorRota() && $aluno->responsavel) {
            $aluno->responsavel->cpf = \App\Support\TermoTransporteData::formatMaskedCpf($aluno->responsavel->cpf);
            $aluno->responsavel->codigo_acesso = '******';
        }

        // URL para validação de autenticidade via QR Code (RN-07)
        $termoNumero = $aluno->matriculaAtiva?->numero_termo_anual ?? 'PENDENTE';
        $validacaoHash = hash('sha256', "GTEM-SEMED-PIRAPORA-{$aluno->id}-{$termoNumero}");
        $qrCodeData = url("/validar-termo/{$aluno->id}?hash=" . substr($validacaoHash, 0, 16));

        return [
            'aluno' => $aluno,
            'irmaos' => $irmaos,
            'faltas_consecutivas' => $faltasConsecutivas,
            'risco_evasao_15_faltas' => $faltasConsecutivas >= 10,
            'qr_code_data' => $qrCodeData,
        ];
    }
}
