<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Abastecimento extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'abastecimentos';

    protected $fillable = [
        'veiculo_id',
        'motorista_id',
        'user_id',
        'data_abastecimento',
        'hora_abastecimento',
        'hodometro_km',
        'tipo_combustivel',
        'quantidade_litros',
        'valor_unitario',
        'valor_total',
        'posto_combustivel',
        'numero_requisicao',
        'cupom_fiscal',
        'tanque_cheio',
        'km_rodados',
        'consumo_medio_kml',
        'observacoes',
    ];

    protected $casts = [
        'data_abastecimento' => 'date',
        'hodometro_km' => 'integer',
        'quantidade_litros' => 'decimal:2',
        'valor_unitario' => 'decimal:3',
        'valor_total' => 'decimal:2',
        'tanque_cheio' => 'boolean',
        'km_rodados' => 'integer',
        'consumo_medio_kml' => 'decimal:2',
    ];

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class, 'veiculo_id');
    }

    public function motorista(): BelongsTo
    {
        return $this->belongsTo(Motorista::class, 'motorista_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
