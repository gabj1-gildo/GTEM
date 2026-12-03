<?php

namespace App\Actions\Driver;

use App\Models\Motorista;

class CreateDriverAction
{
    public function execute(array $data): Motorista
    {
        $cpfLimpo = preg_replace('/\D/', '', $data['cpf']);

        $motorista = Motorista::create([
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
            'status' => $data['status'] ?? 'ATIVO',
        ]);

        if (!empty($data['user_id'])) {
            \App\Models\User::where('id', $data['user_id'])->update(['motorista_id' => $motorista->id]);
        }

        return $motorista;
    }
}
