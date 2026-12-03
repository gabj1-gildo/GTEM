<?php

namespace App\Actions\Abastecimento;

use App\Models\Abastecimento;
use App\Models\Veiculo;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class UpdateAbastecimentoAction
{
    public function execute(Abastecimento $abastecimento, array $data): Abastecimento
    {
        return DB::transaction(function () use ($abastecimento, $data) {
            $snapshotBefore = $abastecimento->toArray();
            $veiculo = Veiculo::findOrFail($data['veiculo_id'] ?? $abastecimento->veiculo_id);

            $hodometro = $data['hodometro_km'] ?? $abastecimento->hodometro_km;
            $litros = (float) ($data['quantidade_litros'] ?? $abastecimento->quantidade_litros);
            $valorUnitario = (float) ($data['valor_unitario'] ?? $abastecimento->valor_unitario);
            $tanqueCheio = $data['tanque_cheio'] ?? $abastecimento->tanque_cheio;
            $tipoCombustivel = $data['tipo_combustivel'] ?? $abastecimento->tipo_combustivel;

            // Regra Anti-Fraude: Validação física da capacidade do tanque
            if ($veiculo->capacidade_tanque && $tipoCombustivel !== 'ARLA_32') {
                $limiteMax = round($veiculo->capacidade_tanque * 1.05, 2);
                if ($litros > $limiteMax) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'quantidade_litros' => "Alerta Anti-Fraude: A quantidade informada ({$litros} L) excede a capacidade física do tanque do veículo {$veiculo->placa} ({$veiculo->capacidade_tanque} L + 5% bocal = {$limiteMax} L). Operação bloqueada para prevenir desvios e adulterações.",
                    ]);
                }
            }

            $kmRodados = null;
            $consumoMedio = null;

            if ($tanqueCheio) {
                $ultimoAbastecimento = Abastecimento::where('veiculo_id', $veiculo->id)
                    ->where('id', '!=', $abastecimento->id)
                    ->where('tanque_cheio', true)
                    ->where('hodometro_km', '<', $hodometro)
                    ->orderByDesc('hodometro_km')
                    ->first();

                if ($ultimoAbastecimento && $litros > 0) {
                    $kmRodados = (int) $hodometro - (int) $ultimoAbastecimento->hodometro_km;
                    if ($kmRodados > 0) {
                        $consumoMedio = round($kmRodados / $litros, 2);
                    }
                }
            }

            $valorTotal = isset($data['valor_total']) && (float) $data['valor_total'] > 0
                ? round((float) $data['valor_total'], 2)
                : round($litros * $valorUnitario, 2);

            $abastecimento->update([
                'veiculo_id' => $veiculo->id,
                'motorista_id' => $data['motorista_id'] ?? $abastecimento->motorista_id,
                'data_abastecimento' => $data['data_abastecimento'] ?? $abastecimento->data_abastecimento,
                'hora_abastecimento' => $data['hora_abastecimento'] ?? $abastecimento->hora_abastecimento,
                'hodometro_km' => $hodometro,
                'tipo_combustivel' => $data['tipo_combustivel'] ?? $abastecimento->tipo_combustivel,
                'quantidade_litros' => $litros,
                'valor_unitario' => $valorUnitario,
                'valor_total' => $valorTotal,
                'posto_combustivel' => $data['posto_combustivel'] ?? $abastecimento->posto_combustivel,
                'numero_requisicao' => $data['numero_requisicao'] ?? $abastecimento->numero_requisicao,
                'cupom_fiscal' => $data['cupom_fiscal'] ?? $abastecimento->cupom_fiscal,
                'tanque_cheio' => $tanqueCheio,
                'km_rodados' => $kmRodados,
                'consumo_medio_kml' => $consumoMedio,
                'observacoes' => $data['observacoes'] ?? $abastecimento->observacoes,
            ]);

            if ((int) $hodometro > (int) $veiculo->km_atual) {
                $veiculo->update(['km_atual' => $hodometro]);
            }

            $abastecimento->refresh();

            AuditService::log(
                'abastecimentos',
                'atualizar',
                $abastecimento->id,
                "Abastecimento #{$abastecimento->id} do veículo {$veiculo->placa} atualizado.",
                $snapshotBefore,
                $abastecimento->toArray()
            );

            return $abastecimento;
        });
    }
}
