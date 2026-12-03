<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitacaoRematriculaItem extends Model
{
    use HasFactory;

    protected $table = 'solicitacao_rematricula_itens';

    protected $fillable = [
        'solicitacao_rematricula_id',
        'aluno_id',
        'escola_id',
        'turno',
        'serie',
        'linha_id',
        'status',
    ];

    public function solicitacaoRematricula(): BelongsTo
    {
        return $this->belongsTo(SolicitacaoRematricula::class, 'solicitacao_rematricula_id');
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class, 'escola_id');
    }

    public function linha(): BelongsTo
    {
        return $this->belongsTo(Linha::class, 'linha_id');
    }
}
