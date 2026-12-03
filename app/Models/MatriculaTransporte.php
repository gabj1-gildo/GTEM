<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MatriculaTransporte extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'matriculas_transporte';

    protected $fillable = [
        'aluno_id',
        'linha_id',
        'escola_id',
        'ano_letivo',
        'numero_termo_anual',
        'identificador_matricula',
        'turno',
        'serie',
        'ponto_embarque',
        'status_vaga',
        'data_inicio',
        'data_fim',
        'termo_assinado_path',
        'termo_assinado_em',
        'termo_recebido_por_user_id',
    ];

    protected $casts = [
        'ano_letivo' => 'integer',
        'data_inicio' => 'date',
        'data_fim' => 'date',
        'termo_assinado_em' => 'datetime',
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

    public function termoRecebidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'termo_recebido_por_user_id');
    }

    public function registrosFrequencia(): HasMany
    {
        return $this->hasMany(RegistroFrequencia::class, 'matricula_transporte_id');
    }

    /**
     * Calcula o total de faltas consecutivas recentes para a regra dos 15 dias
     */
    public function getFaltasConsecutivasAttribute(): int
    {
        $ultimos = $this->registrosFrequencia()
            ->orderBy('data', 'desc')
            ->limit(20)
            ->get();

        $faltas = 0;
        foreach ($ultimos as $registro) {
            if (!$registro->presente) {
                $faltas++;
            } else {
                break;
            }
        }

        return $faltas;
    }
}
