<?php

namespace App\Models;

use Database\Factories\CapaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Capa extends Model
{
    /** @use HasFactory<CapaFactory> */
    use HasFactory;

    protected $fillable = [
        'nombre',
        'slug',
        'tipo',
        'color',
        'fuente',
        'descripcion',
        'orden',
        'visible_por_defecto',
    ];

    protected function casts(): array
    {
        return [
            'visible_por_defecto' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(Feature::class, 'capa_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
