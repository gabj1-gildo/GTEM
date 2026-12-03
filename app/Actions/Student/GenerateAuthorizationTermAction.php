<?php

namespace App\Actions\Student;

use App\Models\Aluno;
use App\Support\TermoTransporteData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class GenerateAuthorizationTermAction
{
    public function execute(Aluno $aluno, bool $inline = false): Response
    {
        if (auth()->user()?->isOperadorRota()) {
            abort(403, 'Acesso restrito: operadores de rota não possuem permissão para emitir termos.');
        }

        $termo = TermoTransporteData::fromAluno($aluno);
        $cfg = config('termo_transporte');

        $pdf = Pdf::loadView('pdf.termo-transporte.modelo-a', [
            'termo' => $termo,
            'cfg' => $cfg,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption([
                'defaultFont' => 'Helvetica',
                'dpi' => 96,
                'isRemoteEnabled' => false,
            ]);

        $safeProtocolo = str_replace(['/', '\\'], '-', $termo['protocolo']);
        $filename = "termo-transporte-{$termo['ano_letivo']}-{$safeProtocolo}.pdf";

        if ($inline) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }
}
