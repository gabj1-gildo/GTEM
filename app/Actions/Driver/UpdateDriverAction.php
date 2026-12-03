<?php

namespace App\Actions\Driver;

use App\Models\Motorista;

class UpdateDriverAction
{
    public function execute(Motorista $motorista, array $data): Motorista
    {
        $cpfLimpo = preg_replace('/\D/', '', $data['cpf']);

        $motorista->update([
            'nome' => mb_strtoupper($data['nome'], 'UTF-8'),
            'cpf' => $cpfLimpo,
            'data_nascimento' => $data['data_nascimento'] ?? null,
            'matricula_funcional' => $data['matricula_funcional'] ?? null,
            'numero_cnh' => $data['numero_cnh'],
            'categoria_cnh' => strtoupper($data['categoria_cnh']),
            'validade_cnh' => $data['validade_cnh'],
            'validade_curso_transporte_escolar' => $data['validade_curso_transporte_escolar'] ?? null,
            'validade_curso_passageiros' => $data['validade_curso_passageiros'] ?? null,
            'telefone' => $data['telefone'] ?? null,
            'status' => $data['status'],
        ]);

        if (array_key_exists('user_id', $data)) {
            \App\Models\User::where('motorista_id', $motorista->id)->update(['motorista_id' => null]);
            if (!empty($data['user_id'])) {
                \App\Models\User::where('id', $data['user_id'])->update(['motorista_id' => $motorista->id]);
            }
        }

        return $motorista;
    }
}
