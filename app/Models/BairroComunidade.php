<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BairroComunidade extends Model
{
    use HasFactory;

    protected $table = 'bairros_comunidades';

    protected $fillable = [
        'nome',
        'zona',
    ];

    public function linhas(): BelongsToMany
    {
        return $this->belongsToMany(Linha::class, 'linha_bairros', 'bairro_id', 'linha_id')
            ->withPivot(['turno', 'sentido'])
            ->withTimestamps();
    }
}
