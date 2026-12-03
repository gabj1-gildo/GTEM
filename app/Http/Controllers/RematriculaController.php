<?php

namespace App\Http\Controllers;

use App\Actions\Rematricula\GenerateRematriculaTermAction;
use App\Actions\Rematricula\SearchGuardianAction;
use App\Actions\Rematricula\SubmitRematriculaAction;
use App\Actions\Rematricula\TrackRematriculaAction;
use App\Http\Requests\Rematricula\ConsultarProtocoloRequest;
use App\Http\Requests\Rematricula\ConsultarRematriculaRequest;
use App\Http\Requests\Rematricula\EnviarRematriculaRequest;
use App\Models\Escola;
use App\Models\Linha;
use App\Models\SolicitacaoRematriculaItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class RematriculaController extends Controller
{
    public function index(): Response
    {
        $linhas = Linha::with(['bairros:id,nome,zona', 'escolas:id,nome'])
            ->select('id', 'nome', 'tipo_itinerario')
            ->orderBy('nome')
            ->get();

        $escolas = Escola::select('id', 'nome', 'rede', 'turnos_disponiveis', 'series_disponiveis')
            ->where('status', 'ATIVA')
            ->orderBy('nome')
            ->get();

        $bairros = \App\Models\BairroComunidade::select('id', 'nome', 'zona')
            ->orderBy('nome')
            ->get();

        return Inertia::render('Rematricula/Index', [
            'linhas' => $linhas,
            'escolas' => $escolas,
            'bairros' => $bairros,
        ]);
    }

    public function consultar(ConsultarRematriculaRequest $request, SearchGuardianAction $action): JsonResponse
    {
        $result = $action->execute($request->validated());

        return response()->json($result);
    }

    public function acompanhar(ConsultarProtocoloRequest $request, TrackRematriculaAction $action): JsonResponse
    {
        $result = $action->execute(
            (string) $request->validated('protocolo'),
            (string) $request->validated('cpf_responsavel')
        );

        return response()->json($result);
    }

    public function cruzarRotas(Request $request, \App\Actions\Rematricula\MatchTransportRoutesAction $action): JsonResponse
    {
        $validated = $request->validate([
            'bairro' => ['required', 'string'],
            'escola_id' => ['nullable', 'integer'],
            'turno' => ['nullable', 'string', 'in:MANHA,TARDE,INTEGRAL'],
        ]);

        $linhas = $action->execute($validated['bairro'], $validated['escola_id'] ?? null, $validated['turno'] ?? null);

        return response()->json([
            'total' => $linhas->count(),
            'linhas' => $linhas,
        ]);
    }

    public function enviar(EnviarRematriculaRequest $request, SubmitRematriculaAction $action): JsonResponse
    {
        return response()->json($action->execute($request->validated()));
    }

    public function termoPdf(string $protocolo, SolicitacaoRematriculaItem $item, GenerateRematriculaTermAction $action): HttpResponse
    {
        return $action->execute($item, $protocolo);
    }
}
