<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Motorista extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'motoristas';

    protected $fillable = [
        'nome',
        'cpf',
        'data_nascimento',
        'matricula_funcional',
        'numero_cnh',
        'categoria_cnh',
        'validade_cnh',
        'validade_curso_transporte_escolar',
        'validade_curso_passageiros',
        'telefone',
        'status',
    ];

    protected $casts = [
        'data_nascimento' => 'date',
        'validade_cnh' => 'date',
        'validade_curso_transporte_escolar' => 'date',
        'validade_curso_passageiros' => 'date',
    ];

    public function linhas(): HasMany
    {
        return $this->hasMany(Linha::class, 'motorista_titular_id');
    }

    public function escalas(): HasMany
    {
        return $this->hasMany(Escala::class, 'motorista_id');
    }

    public function abastecimentos(): HasMany
    {
        return $this->hasMany(Abastecimento::class, 'motorista_id');
    }

    public function afastamentos(): HasMany
    {
        return $this->hasMany(MotoristaAfastamento::class, 'motorista_id');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(User::class, 'motorista_id');
    }

    public const CATEGORIAS_ESCOLARES_VALIDAS = ['D', 'AD', 'AE'];

    /**
     * Verifica se a categoria da CNH atende à exigência legal para transporte escolar (D, AD ou AE).
     */
    public function hasCategoriaEscolarValida(): bool
    {
        return in_array(strtoupper(trim((string) $this->categoria_cnh)), self::CATEGORIAS_ESCOLARES_VALIDAS, true);
    }

    /**
     * Verifica situação da CNH para alertas de 60 e 30 dias (RN-05).
     */
    public function getStatusCnhAttribute(): string
    {
        if (! $this->validade_cnh) {
            return 'VENCIDA';
        }

        $hoje = Carbon::today();
        $validade = Carbon::parse($this->validade_cnh)->startOfDay();
        $diasRestantes = $hoje->diffInDays($validade, false);

        if ($diasRestantes < 0) {
            return 'VENCIDA'; // Bloqueado
        }

        if ($diasRestantes <= 30) {
            return 'CRITICO'; // Alerta Vermelho
        }

        if ($diasRestantes <= 60) {
            return 'ALERTA'; // Alerta Amarelo
        }

        return 'REGULAR'; // Verde
    }

    /**
     * Verifica situação do curso obrigatório de Transporte Escolar (RN-05).
     */
    public function getStatusCursoTransporteEscolarAttribute(): string
    {
        if (! $this->validade_curso_transporte_escolar) {
            return 'PENDENTE';
        }

        $hoje = Carbon::today();
        $validade = Carbon::parse($this->validade_curso_transporte_escolar)->startOfDay();
        $diasRestantes = $hoje->diffInDays($validade, false);

        if ($diasRestantes < 0) {
            return 'VENCIDO';
        }

        if ($diasRestantes <= 30) {
            return 'CRITICO';
        }

        if ($diasRestantes <= 60) {
            return 'ALERTA';
        }

        return 'REGULAR';
    }

    /**
     * Avalia se o condutor está regular e apto para escalação na data de referência (RN-05).
     */
    public function isAptoParaEscala(?Carbon $dataReferencia = null): bool
    {
        $ref = ($dataReferencia ? $dataReferencia->copy() : Carbon::today())->startOfDay();

        if ($this->status !== 'ATIVO' || ! $this->hasCategoriaEscolarValida() || ! $this->validade_cnh) {
            return false;
        }

        if (Carbon::parse($this->validade_cnh)->startOfDay()->isBefore($ref)) {
            return false;
        }

        if (
            $this->validade_curso_transporte_escolar
            && Carbon::parse($this->validade_curso_transporte_escolar)->startOfDay()->isBefore($ref)
        ) {
            return false;
        }

        return true;
    }
}
