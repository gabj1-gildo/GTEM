<?php

namespace App\Actions\Escala;

use App\Models\Escala;
use App\Models\Linha;
use App\Models\Monitor;
use App\Models\Motorista;
use App\Models\Veiculo;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubstituteDriverEscalaAction
{
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $novoMotorista = Motorista::findOrFail($data['novo_motorista_id']);
            $motivo = $data['motivo'] ?? 'Alteração manual de escala realizada pelo gestor de transporte.';
            $monitorId = !empty($data['monitor_id']) ? (int) $data['monitor_id'] : null;
            $removerMonitor = !empty($data['remover_monitor']) || (array_key_exists('monitor_id', $data) && empty($data['monitor_id']));

            $afetadas = 0;
            $monitorNome = null;

            if ($monitorId) {
                $monitor = Monitor::findOrFail($monitorId);
                $monitorNome = $monitor->nome;
            }

            // Modo 1: Escala existente específica
            if (!empty($data['escala_id'])) {
                $escala = Escala::with(['linha', 'motorista'])->findOrFail($data['escala_id']);

                // RN-05: Validação da CNH do novo motorista
                if ($novoMotorista->validade_cnh && Carbon::parse($novoMotorista->validade_cnh)->isBefore($escala->data)) {
                    throw ValidationException::withMessages([
                        'novo_motorista_id' => "O condutor {$novoMotorista->nome} está com CNH vencida na data da escala ({$escala->data->format('d/m/Y')}). Alocação bloqueada (RN-05).",
                    ]);
                }

                // RN-10: Conflito de horário do motorista
                $conflitoMotorista = Escala::whereDate('data', $escala->data)
                    ->where('turno', $escala->turno)
                    ->where('motorista_id', $novoMotorista->id)
                    ->where('id', '!=', $escala->id)
                    ->first();

                if ($conflitoMotorista) {
                    throw ValidationException::withMessages([
                        'novo_motorista_id' => "O condutor {$novoMotorista->nome} já está escalado no turno {$escala->turno} nesta data.",
                    ]);
                }

                // RN-10: Conflito de horário do monitor
                if ($monitorId) {
                    $conflitoMonitor = Escala::whereDate('data', $escala->data)
                        ->where('turno', $escala->turno)
                        ->where('monitor_id', $monitorId)
                        ->where('id', '!=', $escala->id)
                        ->first();

                    if ($conflitoMonitor) {
                        throw ValidationException::withMessages([
                            'monitor_id' => "O monitor {$monitorNome} já está escalado no turno {$escala->turno} nesta data.",
                        ]);
                    }
                }

                $snapshotBefore = $escala->toArray();

                $linhaTitularId = $escala->linha?->motorista_titular_id ?? $escala->motorista_titular_id;
                $isSubstituto = ($novoMotorista->id !== $linhaTitularId);

                $updateData = [
                    'motorista_id' => $novoMotorista->id,
                    'is_substituto' => $isSubstituto,
                    'motivo_substituicao' => $motivo,
                    'status' => 'CONFIRMADA',
                ];

                if (array_key_exists('monitor_id', $data) || $removerMonitor) {
                    $updateData['monitor_id'] = $removerMonitor ? null : $monitorId;
                }

                $escala->update($updateData);
                $afetadas = 1;

                AuditService::log(
                    'escalas',
                    'substituicao_individual',
                    $escala->id,
                    "Escala individual modificada na linha {$escala->linha?->nome} em {$escala->data->format('d/m/Y')}. Motorista: {$novoMotorista->nome}. Monitor: " . ($updateData['monitor_id'] ?? $escala->monitor_id ? 'Alocado' : 'Sem monitor'),
                    $snapshotBefore,
                    $escala->fresh()->toArray()
                );
            }
            // Modo 2: Célula vazia clicada no calendário (criação pontual para um único dia)
            elseif (!empty($data['linha_id']) && !empty($data['data_inicio']) && (empty($data['data_fim']) || $data['data_inicio'] === $data['data_fim'])) {
                $linha = Linha::with(['veiculo', 'motoristaTitular'])->findOrFail($data['linha_id']);
                $dataEscala = Carbon::parse($data['data_inicio'])->format('Y-m-d');
                $turno = $data['turno'] ?? ($linha->turno ?: 'MANHA');

                // RN-05: Validação da CNH do motorista
                if ($novoMotorista->validade_cnh && Carbon::parse($novoMotorista->validade_cnh)->isBefore($dataEscala)) {
                    throw ValidationException::withMessages([
                        'novo_motorista_id' => "O condutor {$novoMotorista->nome} está com CNH vencida na data ({$dataEscala}).",
                    ]);
                }

                // RN-10: Conflito motorista
                $conflitoMotorista = Escala::whereDate('data', $dataEscala)
                    ->where('turno', $turno)
                    ->where('motorista_id', $novoMotorista->id)
                    ->first();

                if ($conflitoMotorista) {
                    throw ValidationException::withMessages([
                        'novo_motorista_id' => "O condutor {$novoMotorista->nome} já está escalado no turno {$turno} nesta data.",
                    ]);
                }

                // RN-10: Conflito monitor
                if ($monitorId) {
                    $conflitoMonitor = Escala::whereDate('data', $dataEscala)
                        ->where('turno', $turno)
                        ->where('monitor_id', $monitorId)
                        ->first();

                    if ($conflitoMonitor) {
                        throw ValidationException::withMessages([
                            'monitor_id' => "O monitor {$monitorNome} já está escalado no turno {$turno} nesta data.",
                        ]);
                    }
                }

                $isSubstituto = ($novoMotorista->id !== $linha->motorista_titular_id);

                $escala = Escala::updateOrCreate(
                    [
                        'data' => $dataEscala,
                        'linha_id' => $linha->id,
                        'turno' => $turno,
                    ],
                    [
                        'veiculo_id' => $linha->veiculo_id ?: (Veiculo::first()?->id ?? 1),
                        'motorista_id' => $novoMotorista->id,
                        'is_substituto' => $isSubstituto,
                        'motorista_titular_id' => $linha->motorista_titular_id,
                        'motivo_substituicao' => $motivo,
                        'monitor_id' => $removerMonitor ? null : $monitorId,
                        'tipo_dia' => Carbon::parse($dataEscala)->isSaturday() ? 'SABADO_LETIVO' : 'DIA_UTIL',
                        'status' => 'CONFIRMADA',
                    ]
                );

                $afetadas = 1;

                AuditService::log(
                    'escalas',
                    'escala_pontual_criada',
                    $escala->id,
                    "Escala avulsa criada para a linha {$linha->nome} em {$dataEscala}. Motorista: {$novoMotorista->nome}",
                    null,
                    $escala->toArray()
                );
            }
            // Modo 3: Substituição em lote por período de datas (ex: férias de 15 dias)
            elseif (!empty($data['linha_id']) && !empty($data['data_inicio']) && !empty($data['data_fim'])) {
                $linhaId = $data['linha_id'];
                $inicio = $data['data_inicio'];
                $fim = $data['data_fim'];

                $escalas = Escala::where('linha_id', $linhaId)
                    ->whereBetween('data', [$inicio, $fim])
                    ->get();

                foreach ($escalas as $esc) {
                    $update = [
                        'motorista_id' => $novoMotorista->id,
                        'is_substituto' => true,
                        'motivo_substituicao' => $motivo,
                        'status' => 'CONFIRMADA',
                    ];
                    if (array_key_exists('monitor_id', $data) || $removerMonitor) {
                        $update['monitor_id'] = $removerMonitor ? null : $monitorId;
                    }
                    $esc->update($update);
                    $afetadas++;
                }

                AuditService::log(
                    'escalas',
                    'substituicao_periodo',
                    null,
                    "Substituição em período: {$afetadas} escalas da linha #{$linhaId} transferidas para {$novoMotorista->nome} entre {$inicio} e {$fim}. Motivo: {$motivo}",
                    null,
                    ['linha_id' => $linhaId, 'total_afetadas' => $afetadas]
                );
            } else {
                throw ValidationException::withMessages([
                    'geral' => 'Informe a escala a ser modificada ou o período de datas da linha.',
                ]);
            }

            return [
                'total_escalas_atualizadas' => $afetadas,
                'motorista_nome' => $novoMotorista->nome,
                'monitor_nome' => $monitorNome,
            ];
        });
    }
}
