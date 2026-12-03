<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Monitor extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'monitores';

    protected $fillable = [
        'nome',
        'cpf',
        'matricula_funcional',
        'telefone',
        'status',
    ];

    public function linhas(): HasMany
    {
        return $this->hasMany(Linha::class, 'monitor_titular_id');
    }

    public function registrosFrequencia(): HasMany
    {
        return $this->hasMany(RegistroFrequencia::class, 'monitor_id');
    }

    public function escalas(): HasMany
    {
        return $this->hasMany(Escala::class, 'monitor_id');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(User::class, 'monitor_id');
    }
}
