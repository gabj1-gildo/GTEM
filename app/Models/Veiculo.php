<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Veiculo extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'veiculos';

    protected $fillable = [
        'e_contas',
        'placa',
        'renavam',
        'chassi',
        'marca',
        'modelo',
        'ano_fabricacao',
        'cor',
        'tipo',
        'capacidade_passageiros',
        'capacidade_tanque',
        'frota',
        'km_inicial',
        'km_atual',
        'intervalo_km_troca_oleo',
        'intervalo_meses_troca_oleo',
        'seguro_ativo',
        'seguradora',
        'apolice_seguro',
        'vencimento_seguro',
        'autorizado_viagem',
        'status',
    ];

    protected $casts = [
        'ano_fabricacao' => 'integer',
        'capacidade_passageiros' => 'integer',
        'capacidade_tanque' => 'integer',
        'km_inicial' => 'integer',
        'km_atual' => 'integer',
        'intervalo_km_troca_oleo' => 'integer',
        'intervalo_meses_troca_oleo' => 'integer',
        'seguro_ativo' => 'boolean',
        'autorizado_viagem' => 'boolean',
        'vencimento_seguro' => 'date',
    ];

    public function ordensManutencao(): HasMany
    {
        return $this->hasMany(OrdemManutencao::class, 'veiculo_id');
    }

    public function controleOleo(): HasOne
    {
        return $this->hasOne(ControleOleo::class, 'veiculo_id');
    }

    public function linhas(): HasMany
    {
        return $this->hasMany(Linha::class, 'veiculo_id');
    }

    public function escalas(): HasMany
    {
        return $this->hasMany(Escala::class, 'veiculo_id');
    }

    public function abastecimentos(): HasMany
    {
        return $this->hasMany(Abastecimento::class, 'veiculo_id');
    }

    /**
     * Retorna o status de alerta preventivo de troca de óleo
     */
    public function getStatusOleoAttribute(): string
    {
        if (!$this->controleOleo) {
            return 'SEM_REGISTRO';
        }

        $saldo = $this->controleOleo->km_proxima_troca - $this->km_atual;

        if ($saldo < 0) {
            return 'VENCIDO'; // Vermelho
        }

        if ($saldo <= 500) {
            return 'ATENCAO'; // Amarelo
        }

        return 'REGULAR'; // Verde
    }
}
