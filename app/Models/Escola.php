<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Escola extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'escolas';

    protected $fillable = [
        'nome',
        'codigo_inep',
        'rede',
        'telefone',
        'turnos_atendidos',
        'series_atendidas',
        'turnos_disponiveis',
        'series_disponiveis',
        'endereco',
        'status',
    ];

    protected $casts = [
        'turnos_disponiveis' => 'array',
        'series_disponiveis' => 'array',
    ];

    public function matriculasTransporte(): HasMany
    {
        return $this->hasMany(MatriculaTransporte::class, 'escola_id');
    }

    public function alunos()
    {
        return $this->hasManyThrough(Aluno::class, MatriculaTransporte::class, 'escola_id', 'id', 'id', 'aluno_id');
    }

    public function zoneamentos(): HasMany
    {
        return $this->hasMany(Zoneamento::class, 'escola_id');
    }

    public function linhas()
    {
        return $this->belongsToMany(Linha::class, 'linha_escolas', 'escola_id', 'linha_id')->withTimestamps();
    }
}
