<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ControleOleo extends Model
{
    use HasFactory;

    protected $table = 'controles_oleo';

    protected $fillable = [
        'veiculo_id',
        'data_ultima_troca',
        'km_ultima_troca',
        'km_proxima_troca',
        'filtro_ar_trocado',
        'filtro_combustivel_trocado',
        'filtro_oleo_trocado',
        'oleo_cambio_trocado',
        'observacoes',
    ];

    protected $casts = [
        'data_ultima_troca' => 'date',
        'km_ultima_troca' => 'integer',
        'km_proxima_troca' => 'integer',
        'filtro_ar_trocado' => 'boolean',
        'filtro_combustivel_trocado' => 'boolean',
        'filtro_oleo_trocado' => 'boolean',
        'oleo_cambio_trocado' => 'boolean',
    ];

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class, 'veiculo_id');
    }
}
