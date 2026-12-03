<?php

namespace App\Actions\Maintenance;

use App\Models\ControleOleo;
use App\Models\OrdemManutencao;
use App\Models\Veiculo;
use Illuminate\Support\Facades\DB;

class RecordOilChangeAction
{
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $veiculo = Veiculo::findOrFail($data['veiculo_id']);
            $kmTroca = (int) $data['km_atual'];
            $dataTroca = $data['data_troca'];
            $oficina = mb_strtoupper(trim($data['oficina_fornecedor']), 'UTF-8');
            $valorTotal = !empty($data['valor_total']) ? (float) $data['valor_total'] : 0.00;

            // 1. Atualiza odômetro do veículo
            if ($kmTroca > $veiculo->km_atual) {
                $veiculo->update(['km_atual' => $kmTroca]);
            }

            // 2. Atualiza ou cria controle preventivo de óleo (+10.000 KM)
            $controle = ControleOleo::updateOrCreate(
                ['veiculo_id' => $veiculo->id],
                [
                    'data_ultima_troca' => $dataTroca,
                    'km_ultima_troca' => $kmTroca,
                    'km_proxima_troca' => $kmTroca + 10000,
                    'filtro_ar_trocado' => (bool) ($data['filtro_ar_trocado'] ?? true),
                    'filtro_combustivel_trocado' => (bool) ($data['filtro_combustivel_trocado'] ?? true),
                    'filtro_oleo_trocado' => (bool) ($data['filtro_oleo_trocado'] ?? true),
                    'oleo_cambio_trocado' => (bool) ($data['oleo_cambio_trocado'] ?? false),
                    'observacoes' => $data['observacoes'] ?? null,
                ]
            );

            // 3. Registra a O.S. Preventiva no histórico financeiro
            $descricao = "TROCA DE ÓLEO DO MOTOR E FILTROS REALIZADA AOS {$kmTroca} KM.";
            if (!empty($data['filtro_oleo_trocado'])) $descricao .= " Filtro de óleo substituído.";
            if (!empty($data['filtro_ar_trocado'])) $descricao .= " Filtro de ar substituído.";
            if (!empty($data['filtro_combustivel_trocado'])) $descricao .= " Filtro de combustível substituído.";

            $ordem = OrdemManutencao::create([
                'veiculo_id' => $veiculo->id,
                'numero_ordem' => 'OLEO-' . date('Ymd-His'),
                'servico_executado' => $descricao,
                'tipo_manutencao' => 'PREVENTIVA',
                'fase' => 'FINALIZADA',
                'oficina_fornecedor' => $oficina,
                'data_servico' => $dataTroca,
                'km_momento' => $kmTroca,
                'valor_pecas' => $valorTotal,
                'valor_servicos' => 0.00,
                'valor_total' => $valorTotal,
                'observacoes' => $data['observacoes'] ?? 'Revisão preventiva periódica de lubrificação.',
            ]);

            return [
                'veiculo' => $veiculo,
                'controle' => $controle,
                'ordem' => $ordem,
                'proxima_troca_km' => $kmTroca + 10000,
            ];
        });
    }
}
