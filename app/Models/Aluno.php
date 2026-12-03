<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Aluno extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'alunos';

    protected $fillable = [
        'responsavel_id',
        'nome',
        'cpf',
        'data_nascimento',
        'sexo',
        'matricula_escolar',
        'cor_raca',
        'nome_mae',
        'nome_pai',
        'parentesco_responsavel',
        'cep',
        'endereco',
        'numero',
        'complemento',
        'bairro',
        'cidade',
        'telefone_contato',
        'telefone_contato_2',
        'necessidades_especiais',
        'detalhes_medicos',
        'status',
    ];

    protected $casts = [
        'data_nascimento' => 'date',
        'necessidades_especiais' => 'boolean',
    ];

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(Responsavel::class, 'responsavel_id');
    }

    public function matriculasTransporte(): HasMany
    {
        return $this->hasMany(MatriculaTransporte::class, 'aluno_id')->orderBy('ano_letivo', 'desc');
    }

    public function matriculaAtiva()
    {
        return $this->hasOne(MatriculaTransporte::class, 'aluno_id')->where('status_vaga', 'ATIVA')->latestOfMany();
    }

    public function matriculaDoAno(?int $ano = null)
    {
        $ano = $ano ?: (int) date('Y');
        return $this->hasOne(MatriculaTransporte::class, 'aluno_id')
            ->where('ano_letivo', $ano)
            ->where('status_vaga', 'ATIVA')
            ->latestOfMany();
    }

    public function filasEspera(): HasMany
    {
        return $this->hasMany(FilaEspera::class, 'aluno_id');
    }
}
