<?php

namespace App\Actions\Driver;

use App\Models\Monitor;

class CreateMonitorAction
{
    public function execute(array $data): Monitor
    {
        $cpfLimpo = !empty($data['cpf']) ? preg_replace('/\D/', '', $data['cpf']) : null;

        $monitor = Monitor::create([
            'nome' => mb_strtoupper($data['nome'], 'UTF-8'),
            'cpf' => $cpfLimpo,
            'matricula_funcional' => $data['matricula_funcional'] ?? null,
            'telefone' => $data['telefone'] ?? null,
            'status' => $data['status'] ?? 'ATIVO',
        ]);

        if (!empty($data['user_id'])) {
            \App\Models\User::where('id', $data['user_id'])->update(['monitor_id' => $monitor->id]);
        }

        return $monitor;
    }
}
