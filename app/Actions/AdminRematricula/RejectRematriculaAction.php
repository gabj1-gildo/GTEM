<?php

namespace App\Actions\AdminRematricula;

use App\Models\SolicitacaoRematricula;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectRematriculaAction
{
    public function execute(SolicitacaoRematricula $rematricula, string $motivo): SolicitacaoRematricula
    {
        if ($rematricula->status !== 'PENDENTE') {
            throw ValidationException::withMessages([
                'rematricula' => 'Esta solicitação já foi analisada anteriormente.',
            ]);
        }

        return DB::transaction(function () use ($rematricula, $motivo) {
            $userId = auth()->id();

            $rematricula->update([
                'status' => 'RECUSADO',
                'homologado_por_user_id' => $userId,
                'homologado_em' => now(),
                'observacoes' => $motivo,
            ]);

            foreach ($rematricula->itens as $item) {
                $item->update(['status' => 'RECUSADO']);
            }

            return $rematricula->fresh(['itens.aluno', 'itens.linha', 'itens.escola', 'homologadoPor']);
        });
    }
}
