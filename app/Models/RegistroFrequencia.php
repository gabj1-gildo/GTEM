<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroFrequencia extends Model
{
    use HasFactory;

    protected $table = 'registros_frequencia';

    protected $fillable = [
        'matricula_transporte_id',
        'data',
        'presente',
        'justificativa',
        'monitor_id',
    ];

    protected $casts = [
        'data' => 'date',
        'presente' => 'boolean',
    ];

    public function matriculaTransporte(): BelongsTo
    {
        return $this->belongsTo(MatriculaTransporte::class, 'matricula_transporte_id');
    }

    public function monitor(): BelongsTo
    {
        return $this->belongsTo(Monitor::class, 'monitor_id');
    }
}
