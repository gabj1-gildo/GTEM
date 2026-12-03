<?php

namespace App\Actions\Driver;

use App\Models\Monitor;

class UpdateMonitorAction
{
    public function execute(Monitor $monitor, array $data): Monitor
    {
        $cpfLimpo = !empty($data['cpf']) ? preg_replace('/\D/', '', $data['cpf']) : null;

        $monitor->update([
            'nome' => mb_strtoupper($data['nome'], 'UTF-8'),
            'cpf' => $cpfLimpo,
            'matricula_funcional' => $data['matricula_funcional'] ?? null,
            'telefone' => $data['telefone'] ?? null,
            'status' => $data['status'] ?? 'ATIVO',
        ]);

        if (array_key_exists('user_id', $data)) {
            \App\Models\User::where('monitor_id', $monitor->id)->update(['monitor_id' => null]);
            if (!empty($data['user_id'])) {
                \App\Models\User::where('id', $data['user_id'])->update(['monitor_id' => $monitor->id]);
            }
        }

        return $monitor;
    }
}

