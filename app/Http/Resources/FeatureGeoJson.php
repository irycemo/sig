<?php

namespace App\Http\Resources;

use App\Models\Feature;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Feature
 */
class FeatureGeoJson extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'type' => 'Feature',
            'id' => $this->id,
            'properties' => [
                'capa' => $this->capa?->slug,
                'nombre' => $this->nombre,
                'atributos' => $this->atributos ?? new \stdClass,
            ],
            'geometry' => isset($this->geojson) && $this->geojson !== null
                ? json_decode($this->geojson, true)
                : null,
        ];
    }
}
