<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Linha extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'linhas';

    protected $fillable = [
        'nome',
        'tipo_itinerario',
        'turno',
        'ano_letivo',
        'km_estimada',
        'veiculo_id',
        'motorista_titular_id',
        'monitor_titular_id',
        'itinerario_fazendas_pontos',
        'observacoes',
        'linha_origem_id',
    ];

    protected $casts = [
        'ano_letivo' => 'integer',
        'linha_origem_id' => 'integer',
        'km_estimada' => 'decimal:2',
    ];

    public function linhaOrigem(): BelongsTo
    {
        return $this->belongsTo(self::class, 'linha_origem_id');
    }

    public function versoesSubsequentes(): HasMany
    {
        return $this->hasMany(self::class, 'linha_origem_id');
    }

    public function scopeAnoLetivo($query, ?int $ano = null)
    {
        $ano = $ano ?: (int) (session('ano_letivo_selecionado') ?: 2026);
        return $query->where('ano_letivo', $ano);
    }

    public function veiculo(): BelongsTo
    {
        return $this->belongsTo(Veiculo::class, 'veiculo_id');
    }

    public function motoristaTitular(): BelongsTo
    {
        return $this->belongsTo(Motorista::class, 'motorista_titular_id');
    }

    public function monitorTitular(): BelongsTo
    {
        return $this->belongsTo(Monitor::class, 'monitor_titular_id');
    }

    public function matriculasTransporte(): HasMany
    {
        return $this->hasMany(MatriculaTransporte::class, 'linha_id');
    }

    public function zoneamentos(): HasMany
    {
        return $this->hasMany(Zoneamento::class, 'linha_id');
    }

    public function bairros()
    {
        return $this->belongsToMany(BairroComunidade::class, 'linha_bairros', 'linha_id', 'bairro_id')
            ->withPivot(['turno', 'sentido'])
            ->withTimestamps();
    }

    public function escolas()
    {
        return $this->belongsToMany(Escola::class, 'linha_escolas', 'linha_id', 'escola_id')
            ->withTimestamps();
    }

    public function filasEspera(): HasMany
    {
        return $this->hasMany(FilaEspera::class, 'linha_id');
    }

    public function escalas(): HasMany
    {
        return $this->hasMany(Escala::class, 'linha_id');
    }

    /**
     * Calcula a ocupação atual da linha
     */
    public function getAlunosAtivosCountAttribute(): int
    {
        return $this->matriculasTransporte()->where('status_vaga', 'ATIVA')->count();
    }

    public function getCapacidadeAttribute(): int
    {
        return $this->veiculo ? $this->veiculo->capacidade_passageiros : 0;
    }

    public function getVagasRestantesAttribute(): int
    {
        return max(0, $this->capacidade - $this->alunos_ativos_count);
    }
}
