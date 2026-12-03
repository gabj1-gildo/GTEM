<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FilaEspera extends Model
{
    use HasFactory;

    protected $table = 'filas_espera';

    protected $fillable = [
        'aluno_id',
        'linha_id',
        'escola_id',
        'ano_letivo',
        'turno',
        'posicao',
        'data_solicitacao',
        'data_atendimento',
        'status',
        'observacoes',
    ];

    protected $casts = [
        'ano_letivo' => 'integer',
        'posicao' => 'integer',
        'data_solicitacao' => 'datetime',
        'data_atendimento' => 'datetime',
    ];

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class, 'aluno_id');
    }

    public function linha(): BelongsTo
    {
        return $this->belongsTo(Linha::class, 'linha_id');
    }

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class, 'escola_id');
    }
}
