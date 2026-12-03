<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'motorista_id',
        'monitor_id',
        'ativo',
        'cpf',
        'telefone',
        'two_factor_code',
        'two_factor_expires_at',
        'two_factor_enabled',
        'two_factor_attempts',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ativo' => 'boolean',
            'motorista_id' => 'integer',
            'monitor_id' => 'integer',
            'two_factor_expires_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
            'two_factor_attempts' => 'integer',
        ];
    }

    public function motorista(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Motorista::class, 'motorista_id');
    }

    public function monitor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Monitor::class, 'monitor_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isGestorFrota(): bool
    {
        return in_array($this->role, ['admin', 'gestor_frota']);
    }

    public function isAtendente(): bool
    {
        return in_array($this->role, ['admin', 'atendente']);
    }

    public function isMonitor(): bool
    {
        return $this->role === 'monitor';
    }

    public function isMotorista(): bool
    {
        return $this->role === 'motorista';
    }

    public function isOperadorRota(): bool
    {
        return in_array($this->role, ['motorista', 'monitor'], true);
    }

    public function resolveMotorista(): ?Motorista
    {
        if ($this->role !== 'motorista') {
            return null;
        }

        // 1. Vínculo explícito via motorista_id
        if ($this->motorista_id) {
            return $this->motorista;
        }

        // 2. Vínculo por CPF (se cadastrado)
        if (!empty($this->cpf)) {
            $cpfLimpo = preg_replace('/\D/', '', $this->cpf);
            $motorista = Motorista::where('cpf', $cpfLimpo)->first();
            if ($motorista) {
                return $motorista;
            }
        }

        // 3. Vínculo por Nome Exato
        $motoristaNome = Motorista::whereRaw('LOWER(nome) = ?', [mb_strtolower(trim($this->name))])->first();
        if ($motoristaNome) {
            return $motoristaNome;
        }

        return null;
    }

    public function resolveMonitor(): ?Monitor
    {
        if ($this->role !== 'monitor') {
            return null;
        }

        // 1. Vínculo explícito via monitor_id
        if ($this->monitor_id) {
            return $this->monitor;
        }

        // 2. Vínculo por CPF (se cadastrado)
        if (!empty($this->cpf)) {
            $cpfLimpo = preg_replace('/\D/', '', $this->cpf);
            $monitor = Monitor::where('cpf', $cpfLimpo)->first();
            if ($monitor) {
                return $monitor;
            }
        }

        // 3. Vínculo por Nome Exato
        $monitorNome = Monitor::whereRaw('LOWER(nome) = ?', [mb_strtolower(trim($this->name))])->first();
        if ($monitorNome) {
            return $monitorNome;
        }

        return null;
    }

    /**
     * Retorna array de IDs das linhas vinculadas ao operador (null se for admin, atendente ou gestor_frota).
     *
     * @return int[]|null
     */
    public function getLinkedLinhaIds(): ?array
    {
        if (!in_array($this->role, ['motorista', 'monitor'], true)) {
            return null;
        }

        if ($this->role === 'motorista') {
            $motorista = $this->resolveMotorista();
            if (!$motorista) {
                return [];
            }

            $linhasTitular = Linha::where('motorista_titular_id', $motorista->id)->pluck('id')->toArray();
            $linhasEscala = Escala::where('motorista_id', $motorista->id)->pluck('linha_id')->toArray();

            return array_values(array_unique(array_merge($linhasTitular, $linhasEscala)));
        }

        if ($this->role === 'monitor') {
            $monitor = $this->resolveMonitor();
            if (!$monitor) {
                return [];
            }

            $linhasTitular = Linha::where('monitor_titular_id', $monitor->id)->pluck('id')->toArray();
            $linhasEscala = Escala::where('monitor_id', $monitor->id)->pluck('linha_id')->toArray();

            return array_values(array_unique(array_merge($linhasTitular, $linhasEscala)));
        }

        return null;
    }

    /**
     * Retorna array de IDs dos veículos vinculados ao motorista (null se for admin, atendente ou gestor_frota).
     *
     * @return int[]|null
     */
    public function getLinkedVeiculoIds(): ?array
    {
        if (!in_array($this->role, ['motorista', 'monitor'], true)) {
            return null;
        }

        if ($this->role === 'motorista') {
            $motorista = $this->resolveMotorista();
            if (!$motorista) {
                return [];
            }

            $linhaIds = $this->getLinkedLinhaIds() ?? [];
            $veiculosLinha = Linha::whereIn('id', $linhaIds)->whereNotNull('veiculo_id')->pluck('veiculo_id')->toArray();
            $veiculosEscala = Escala::where('motorista_id', $motorista->id)->whereNotNull('veiculo_id')->pluck('veiculo_id')->toArray();

            return array_values(array_unique(array_merge($veiculosLinha, $veiculosEscala)));
        }

        return [];
    }
}
