<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrdemManutencao extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ordens_manutencao';

    protected $fillable = [
        'veiculo_id',
        'numero_ordem',
        'servico_executado',
        'tipo_manutencao',
        'fase',
        'oficina_fornecedor',
        'data_servico',
        'km_momento',
        'valor_pecas',
        'valor_servicos',
        'valor_total',
        'observacoes',
    ];

    protected $casts = [
        'data_servico' => 'date',
        'km_momento' => 'integer',
        'valor_pecas' => 'decimal:2',
        'valor_servicos' => 'decimal:2',
        'valor_total' => 'decimal:2',
    ];

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class, 'veiculo_id');
    }
}
