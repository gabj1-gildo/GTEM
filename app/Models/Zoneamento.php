<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Zoneamento extends Model
{
    use HasFactory;

    protected $table = 'zoneamentos';

    protected $fillable = [
        'localidade_origem',
        'turno',
        'escola_id',
        'linha_id',
    ];

    public function escola(): BelongsTo
    {
        return $this->belongsTo(Escola::class, 'escola_id');
    }

    public function linha(): BelongsTo
    {
        return $this->belongsTo(Linha::class, 'linha_id');
    }
}
