<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Responsavel extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'responsaveis';

    protected $fillable = [
        'nome',
        'cpf',
        'data_nascimento',
        'codigo_acesso',
        'telefone_principal',
        'telefone_secundario',
        'endereco_residencial',
        'bairro_comunidade',
        'zona',
        'tentativas_falhas',
        'bloqueado_ate',
        'ultimo_acesso_em',
    ];

    protected $casts = [
        'data_nascimento' => 'date',
        'tentativas_falhas' => 'integer',
        'bloqueado_ate' => 'datetime',
        'ultimo_acesso_em' => 'datetime',
    ];

    public function alunos(): HasMany
    {
        return $this->hasMany(Aluno::class, 'responsavel_id');
    }

    public function solicitacoesRematricula(): HasMany
    {
        return $this->hasMany(SolicitacaoRematricula::class, 'responsavel_id');
    }
}
