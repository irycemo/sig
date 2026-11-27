<?php

namespace App\Http\Resources;

use App\Models\Capa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Capa
 */
class CapaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'tipo' => $this->tipo,
            'color' => $this->color,
            'fuente' => $this->fuente,
            'descripcion' => $this->descripcion,
            'orden' => $this->orden,
            'visible_por_defecto' => $this->visible_por_defecto,
            'carga_por_viewport' => $this->carga_por_viewport,
            'zoom_minimo' => $this->zoom_minimo,
            'total_features' => $this->features_count ?? 0,
            'features_url' => url("/api/capas/{$this->slug}/features"),
        ];
    }
}
