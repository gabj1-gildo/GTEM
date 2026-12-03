<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SolicitacaoRematricula extends Model
{
    use HasFactory;

    protected $table = 'solicitacoes_rematricula';

    protected $fillable = [
        'responsavel_id',
        'protocolo',
        'ano_letivo_alvo',
        'comprovante_residencia_path',
        'status',
        'homologado_por_user_id',
        'homologado_em',
        'observacoes',
    ];

    protected $casts = [
        'ano_letivo_alvo' => 'integer',
        'homologado_em' => 'datetime',
    ];

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(Responsavel::class, 'responsavel_id');
    }

    public function homologadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'homologado_por_user_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(SolicitacaoRematriculaItem::class, 'solicitacao_rematricula_id');
    }
}
