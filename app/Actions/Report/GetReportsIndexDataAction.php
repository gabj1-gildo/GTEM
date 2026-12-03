<?php

namespace App\Actions\Report;

use Illuminate\Http\Request;

class GetReportsIndexDataAction
{
    public function __construct(
        protected GenerateSeteReportAction $seteAction,
        protected GenerateFundebCensusReportAction $atendimentoAction,
        protected GenerateTceMaintenanceReportAction $manutencoesAction
    ) {}

    public function execute(Request $request): array
    {
        $isFleetOnly = $request->user()?->role === 'gestor_frota';

        if ($isFleetOnly) {
            return [
                'sete' => null,
                'atendimento' => null,
                'manutencoes' => $this->manutencoesAction->execute($request),
                'activeTab' => 'manutencoes',
                'allowedTabs' => ['manutencoes'],
            ];
        }

        $ano = (int) ($request->input('ano_letivo') ?: session('ano_letivo_selecionado') ?: 2026);
        $rawTab = $request->input('tab', 'sete');
        $tab = match ($rawTab) {
            'atendimento', 'fundeb' => 'atendimento',
            'manutencoes', 'tce' => 'manutencoes',
            default => 'sete',
        };

        return [
            'sete' => $this->seteAction->execute($request, $ano),
            'atendimento' => $this->atendimentoAction->execute($ano),
            'manutencoes' => $this->manutencoesAction->execute($request),
            'activeTab' => $tab,
            'allowedTabs' => ['sete', 'atendimento', 'manutencoes'],
        ];
    }
}
