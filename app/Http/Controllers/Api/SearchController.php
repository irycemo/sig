<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Feature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    /**
     * Busca features por nombre en todas las capas (máximo 20).
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $q = trim($validated['q']);

        $features = Feature::query()
            ->select(
                'features.id',
                'features.nombre',
                'features.capa_id',
                // ST_Centroid no está implementado para SRIDs geográficos
                // (4326), así que se relabela la geometría a SRID 0 solo
                // para el cálculo: las coordenadas lon/lat no cambian.
                DB::raw('ST_X(ST_Centroid(ST_SRID(features.geometry, 0))) AS lon'),
                DB::raw('ST_Y(ST_Centroid(ST_SRID(features.geometry, 0))) AS lat'),
            )
            ->where('features.nombre', 'like', "%{$q}%")
            ->orderBy('features.nombre')
            ->limit(20)
            ->get()
            ->map(function ($feature) {
                $capa = $feature->capa;

                return [
                    'id' => $feature->id,
                    'nombre' => $feature->nombre,
                    'capa' => [
                        'slug' => $capa->slug,
                        'nombre' => $capa->nombre,
                        'color' => $capa->color,
                        'tipo' => $capa->tipo,
                    ],
                    'lon' => (float) $feature->lon,
                    'lat' => (float) $feature->lat,
                ];
            });

        return response()->json(['q' => $q, 'data' => $features]);
    }
}
