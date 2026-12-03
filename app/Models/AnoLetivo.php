<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnoLetivo extends Model
{
    use HasFactory;

    protected $table = 'anos_letivos';

    protected $fillable = [
        'ano',
        'nome',
        'data_inicio',
        'data_fim',
        'dias_letivos',
        'ativo',
        'permite_rematricula',
        'status',
    ];

    protected $casts = [
        'ano' => 'integer',
        'data_inicio' => 'date',
        'data_fim' => 'date',
        'dias_letivos' => 'integer',
        'ativo' => 'boolean',
        'permite_rematricula' => 'boolean',
    ];

    public function scopeAtivo($query)
    {
        return $query->where('ativo', true);
    }

    public static function getAtivo(): self
    {
        return self::where('ativo', true)->first() ?? self::firstOrCreate(
            ['ano' => 2026],
            [
                'nome' => 'Ano Letivo 2026',
                'data_inicio' => '2026-02-02',
                'data_fim' => '2026-12-18',
                'dias_letivos' => 200,
                'ativo' => true,
                'permite_rematricula' => true,
                'status' => 'ABERTO',
            ]
        );
    }

    public function matriculasTransporte(): HasMany
    {
        return $this->hasMany(MatriculaTransporte::class, 'ano_letivo', 'ano');
    }

    public function filasEspera(): HasMany
    {
        return $this->hasMany(FilaEspera::class, 'ano_letivo', 'ano');
    }
}
