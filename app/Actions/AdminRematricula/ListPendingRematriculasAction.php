<?php

namespace App\Actions\AdminRematricula;

use App\Models\SolicitacaoRematricula;
use App\Models\SolicitacaoRematriculaItem;
use Illuminate\Http\Request;

class ListPendingRematriculasAction
{
    public function execute(Request $request): array
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $query = SolicitacaoRematricula::with([
            'responsavel',
            'homologadoPor',
            'itens.aluno',
            'itens.escola',
            'itens.linha',
        ]);

        if (!empty($search)) {
            $cleanedDigits = preg_replace('/\D/', '', $search);
            $query->where(function ($q) use ($search, $cleanedDigits) {
                $q->where('protocolo', 'ilike', "%{$search}%")
                  ->orWhereHas('responsavel', function ($rq) use ($search, $cleanedDigits) {
                      $rq->where('nome', 'ilike', "%{$search}%")
                         ->orWhere('cpf', 'ilike', "%{$search}%")
                         ->orWhere('codigo_acesso', 'ilike', "%{$search}%");

                      if (!empty($cleanedDigits) && strlen($cleanedDigits) >= 3) {
                          $rq->orWhere('cpf', 'ilike', "%{$cleanedDigits}%");
                      }
                  })
                  ->orWhereHas('itens.aluno', function ($aq) use ($search) {
                      $aq->where('nome', 'ilike', "%{$search}%");
                  });
            });
        }

        if (!empty($status)) {
            $query->where('status', $status);
        }

        $rematriculas = $query->orderByRaw("CASE WHEN status = 'PENDENTE' THEN 1 ELSE 2 END")
            ->orderBy('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        // KPIs
        $totalPendentes = SolicitacaoRematricula::where('status', 'PENDENTE')->count();
        $totalHomologadas = SolicitacaoRematricula::where('status', 'HOMOLOGADO')->count();
        $totalRecusadas = SolicitacaoRematricula::where('status', 'RECUSADO')->count();
        $totalAlunosAtendidos = SolicitacaoRematriculaItem::where('status', 'HOMOLOGADO')->count();

        return [
            'rematriculas' => $rematriculas,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'stats' => [
                'total_pendentes' => $totalPendentes,
                'total_homologadas' => $totalHomologadas,
                'total_recusadas' => $totalRecusadas,
                'total_alunos_atendidos' => $totalAlunosAtendidos,
            ],
            'linhas' => \App\Models\Linha::select('id', 'nome', 'tipo_itinerario')->orderBy('nome')->get(),
            'escolas' => \App\Models\Escola::select('id', 'nome')->orderBy('nome')->get(),
        ];
    }
}
