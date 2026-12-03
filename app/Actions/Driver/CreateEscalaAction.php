<?php

namespace App\Actions\Driver;

use App\Models\Escala;
use App\Models\Motorista;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class CreateEscalaAction
{
    public function execute(array $data): Escala
    {
        $dataEscala = Carbon::parse($data['data']);
        $motorista = Motorista::findOrFail($data['motorista_id']);

        // RN-05: Validação impeditiva de CNH vencida
        if ($motorista->validade_cnh && Carbon::parse($motorista->validade_cnh)->isBefore($dataEscala)) {
            throw ValidationException::withMessages([
                'motorista_id' => "O motorista {$motorista->nome} está com a CNH vencida na data da escala ({$dataEscala->format('d/m/Y')}). Conforme a RN-05, a alocação é bloqueada.",
            ]);
        }

        // RN-10: Conflito de motorista no mesmo dia e turno
        $conflitoMotorista = Escala::whereDate('data', $data['data'])
            ->where('turno', $data['turno'])
            ->where('motorista_id', $data['motorista_id'])
            ->where('linha_id', '!=', $data['linha_id'])
            ->with('linha')
            ->first();

        if ($conflitoMotorista) {
            throw ValidationException::withMessages([
                'motorista_id' => "O motorista {$motorista->nome} já está escalado no turno {$data['turno']} na linha {$conflitoMotorista->linha->nome}.",
            ]);
        }

        // RN-10: Conflito de veículo no mesmo dia e turno
        $conflitoVeiculo = Escala::whereDate('data', $data['data'])
            ->where('turno', $data['turno'])
            ->where('veiculo_id', $data['veiculo_id'])
            ->where('linha_id', '!=', $data['linha_id'])
            ->with(['veiculo', 'linha'])
            ->first();

        if ($conflitoVeiculo) {
            throw ValidationException::withMessages([
                'veiculo_id' => "O veículo {$conflitoVeiculo->veiculo->placa} já está alocado no turno {$data['turno']} na linha {$conflitoVeiculo->linha->nome}.",
            ]);
        }

        // RN-10: Conflito de monitor no mesmo dia e turno
        if (!empty($data['monitor_id'])) {
            $conflitoMonitor = Escala::whereDate('data', $data['data'])
                ->where('turno', $data['turno'])
                ->where('monitor_id', $data['monitor_id'])
                ->where('linha_id', '!=', $data['linha_id'])
                ->with(['monitor', 'linha'])
                ->first();

            if ($conflitoMonitor) {
                throw ValidationException::withMessages([
                    'monitor_id' => "O(A) monitor(a) {$conflitoMonitor->monitor->nome} já está escalado(a) no turno {$data['turno']} na linha {$conflitoMonitor->linha->nome}.",
                ]);
            }
        }

        $dataFormatada = Carbon::parse($data['data'])->format('Y-m-d');

        $escala = Escala::whereDate('data', $dataFormatada)
            ->where('linha_id', $data['linha_id'])
            ->where('turno', $data['turno'])
            ->first();

        $dadosPayload = [
            'data' => $dataFormatada,
            'linha_id' => $data['linha_id'],
            'turno' => $data['turno'],
            'veiculo_id' => $data['veiculo_id'],
            'motorista_id' => $data['motorista_id'],
            'monitor_id' => $data['monitor_id'] ?? null,
            'tipo_dia' => $data['tipo_dia'] ?? 'DIA_UTIL',
            'status' => 'CONFIRMADA',
            'observacoes' => $data['observacoes'] ?? null,
        ];

        if ($escala) {
            $escala->update($dadosPayload);
            return $escala->fresh();
        }

        return Escala::create($dadosPayload);
    }
}
