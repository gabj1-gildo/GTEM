<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Escala extends Model
{
    use HasFactory;

    protected $table = 'escalas';

    protected $fillable = [
        'data',
        'linha_id',
        'veiculo_id',
        'motorista_id',
        'is_substituto',
        'motorista_titular_id',
        'motivo_substituicao',
        'monitor_id',
        'turno',
        'tipo_dia',
        'status',
        'observacoes',
    ];

    protected $casts = [
        'data' => 'date',
        'is_substituto' => 'boolean',
    ];

    public function setDataAttribute($value): void
    {
        $this->attributes['data'] = $value ? \Carbon\Carbon::parse($value)->format('Y-m-d') : null;
    }

    public function linha(): BelongsTo
    {
        return $this->belongsTo(Linha::class, 'linha_id');
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class, 'veiculo_id');
    }

    public function motorista(): BelongsTo
    {
        return $this->belongsTo(Motorista::class, 'motorista_id');
    }

    public function motoristaTitular(): BelongsTo
    {
        return $this->belongsTo(Motorista::class, 'motorista_titular_id');
    }

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class, 'monitor_id');
    }
}
