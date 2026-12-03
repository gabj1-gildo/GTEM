<?php

namespace App\Actions\Abastecimento;

use App\Models\Abastecimento;
use App\Models\Veiculo;
use App\Services\AuditService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateAbastecimentoAction
{
    public function execute(array $data): Abastecimento
    {
        return DB::transaction(function () use ($data) {
            $veiculo = Veiculo::findOrFail($data['veiculo_id']);

            // Regra Anti-Fraude: Validação física da capacidade do tanque
            if ($veiculo->capacidade_tanque && ($data['tipo_combustivel'] ?? '') !== 'ARLA_32') {
                $limiteMax = round($veiculo->capacidade_tanque * 1.05, 2);
                if ((float) $data['quantidade_litros'] > $limiteMax) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'quantidade_litros' => "Alerta Anti-Fraude: A quantidade informada ({$data['quantidade_litros']} L) excede a capacidade física do tanque do veículo {$veiculo->placa} ({$veiculo->capacidade_tanque} L + 5% bocal = {$limiteMax} L). Operação bloqueada para prevenir desvios e adulterações.",
                    ]);
                }
            }

            $kmRodados = null;
            $consumoMedio = null;

            // Cálculo do consumo se for tanque cheio e houver abastecimento anterior de tanque cheio
            if (!empty($data['tanque_cheio'])) {
                $ultimoAbastecimento = Abastecimento::where('veiculo_id', $veiculo->id)
                    ->where('tanque_cheio', true)
                    ->where('hodometro_km', '<', $data['hodometro_km'])
                    ->orderByDesc('hodometro_km')
                    ->first();

                if ($ultimoAbastecimento && (float) $data['quantidade_litros'] > 0) {
                    $kmRodados = (int) $data['hodometro_km'] - (int) $ultimoAbastecimento->hodometro_km;
                    if ($kmRodados > 0) {
                        $consumoMedio = round($kmRodados / (float) $data['quantidade_litros'], 2);
                    }
                }
            }

            $valorTotal = isset($data['valor_total']) && (float) $data['valor_total'] > 0
                ? round((float) $data['valor_total'], 2)
                : round((float) $data['quantidade_litros'] * (float) $data['valor_unitario'], 2);

            $abastecimento = Abastecimento::create([
                'veiculo_id' => $veiculo->id,
                'motorista_id' => $data['motorista_id'] ?? null,
                'user_id' => Auth::id(),
                'data_abastecimento' => $data['data_abastecimento'],
                'hora_abastecimento' => $data['hora_abastecimento'] ?? null,
                'hodometro_km' => $data['hodometro_km'],
                'tipo_combustivel' => $data['tipo_combustivel'] ?? 'DIESEL_S10',
                'quantidade_litros' => $data['quantidade_litros'],
                'valor_unitario' => $data['valor_unitario'],
                'valor_total' => $valorTotal,
                'posto_combustivel' => $data['posto_combustivel'],
                'numero_requisicao' => $data['numero_requisicao'] ?? null,
                'cupom_fiscal' => $data['cupom_fiscal'] ?? null,
                'tanque_cheio' => $data['tanque_cheio'] ?? true,
                'km_rodados' => $kmRodados,
                'consumo_medio_kml' => $consumoMedio,
                'observacoes' => $data['observacoes'] ?? null,
            ]);

            // Atualiza hodômetro do veículo se o abastecimento informar KM maior
            if ((int) $data['hodometro_km'] > (int) $veiculo->km_atual) {
                $veiculo->update(['km_atual' => $data['hodometro_km']]);
            }

            AuditService::log(
                'abastecimentos',
                'criar',
                $abastecimento->id,
                "Registro de abastecimento do veículo {$veiculo->placa}: {$abastecimento->quantidade_litros}L ({$abastecimento->tipo_combustivel}) aos {$abastecimento->hodometro_km} KM.",
                null,
                $abastecimento->toArray()
            );

            return $abastecimento;
        });
    }
}
