<?php

namespace App\Actions\Rematricula;

use App\Models\SolicitacaoRematriculaItem;
use App\Support\TermoTransporteData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class GenerateRematriculaTermAction
{
    public function execute(SolicitacaoRematriculaItem $item, ?string $expectedProtocolo = null): Response
    {
        $item->loadMissing([
            'solicitacaoRematricula.responsavel',
            'aluno.responsavel',
            'aluno.matriculaAtiva.linha',
            'escola',
            'linha',
        ]);

        if ($expectedProtocolo !== null) {
            $protocoloAtual = trim((string) $item->solicitacaoRematricula?->protocolo);
            $decodedExpected = trim(urldecode($expectedProtocolo));

            $cleanAtual = preg_replace('#[^a-zA-Z0-9]#', '', $protocoloAtual);
            $cleanExpected = preg_replace('#[^a-zA-Z0-9]#', '', $decodedExpected);

            if (strcasecmp($cleanAtual, $cleanExpected) !== 0 && strcasecmp($protocoloAtual, $decodedExpected) !== 0) {
                abort(404, 'Solicitação de rematrícula não corresponde ao protocolo informado.');
            }
        }

        $termo = TermoTransporteData::fromRematriculaItem($item);
        $cfg = config('termo_transporte');

        $pdf = Pdf::loadView('pdf.termo-transporte.modelo-a', [
            'termo' => $termo,
            'cfg' => $cfg,
        ]);

        $pdf->setPaper('a4', 'portrait');

        $nomeArquivo = sprintf(
            'Termo_Rematricula_%s_%s.pdf',
            str_replace('/', '-', $termo['protocolo'] ?: (string) $item->id),
            Str::slug($termo['aluno']['nome'] ?: 'estudante', '_')
        );

        return $pdf->stream($nomeArquivo);
    }
}

