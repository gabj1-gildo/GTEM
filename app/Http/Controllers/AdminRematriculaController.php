<?php

namespace App\Http\Controllers;

use App\Actions\AdminRematricula\HomologateRematriculaAction;
use App\Actions\AdminRematricula\ListPendingRematriculasAction;
use App\Actions\AdminRematricula\RejectRematriculaAction;
use App\Http\Requests\AdminRematricula\RejectRematriculaRequest;
use App\Models\SolicitacaoRematricula;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

use App\Actions\Rematricula\ResetGuardianAccessCodeAction;
use App\Models\Responsavel;

class AdminRematriculaController extends Controller
{
    public function index(Request $request, ListPendingRematriculasAction $action): Response
    {
        $data = $action->execute($request);

        return Inertia::render('AdminRematricula/Index', $data);
    }

    public function deferir(SolicitacaoRematricula $rematricula, HomologateRematriculaAction $action): RedirectResponse
    {
        $action->execute($rematricula);

        return redirect()->route('admin.rematriculas.index')
            ->with('success', "Solicitação {$rematricula->protocolo} homologada com sucesso! Vagas reservadas e termos gerados.");
    }

    public function indeferir(RejectRematriculaRequest $request, SolicitacaoRematricula $rematricula, RejectRematriculaAction $action): RedirectResponse
    {
        $action->execute($rematricula, $request->validated('motivo_recusa'));

        return redirect()->route('admin.rematriculas.index')
            ->with('success', "Solicitação {$rematricula->protocolo} indeferida com justificativa registrada.");
    }

    public function regerarCodigo(Responsavel $responsavel, ResetGuardianAccessCodeAction $action): RedirectResponse
    {
        $responsavel = $action->execute($responsavel);

        return back()->with('success', "Novo código familiar gerado para {$responsavel->nome}: {$responsavel->codigo_acesso}");
    }

    public function alterarLinha(Request $request, \App\Models\SolicitacaoRematriculaItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'linha_id' => ['nullable', 'exists:linhas,id'],
        ]);

        $item->update(['linha_id' => $validated['linha_id']]);

        return back()->with('success', 'Linha de transporte do estudante atualizada com sucesso!');
    }

    public function atualizarItem(Request $request, \App\Models\SolicitacaoRematriculaItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'escola_id' => ['required', 'exists:escolas,id'],
            'turno' => ['required', 'in:MANHA,TARDE,NOITE,INTEGRAL'],
            'serie' => ['nullable', 'string', 'max:50'],
            'linha_id' => ['nullable', 'exists:linhas,id'],
        ]);

        $snapshotBefore = $item->toArray();
        $item->update($validated);
        $item->refresh();

        \App\Services\AuditService::log(
            'rematriculas',
            'atualizar_item',
            $item->id,
            "Dados da solicitação do estudante {$item->aluno?->nome} (Protocolo {$item->solicitacao?->protocolo}) atualizados pelo servidor.",
            $snapshotBefore,
            $item->toArray()
        );

        return back()->with('success', "Dados da solicitação de {$item->aluno?->nome} atualizados com sucesso!");
    }

    public function termoPdf(\App\Models\SolicitacaoRematriculaItem $item, \App\Actions\Rematricula\GenerateRematriculaTermAction $action): \Illuminate\Http\Response
    {
        return $action->execute($item);
    }
}
