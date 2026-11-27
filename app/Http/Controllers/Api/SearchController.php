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

        // ST_Centroid no está implementado para SRIDs geográficos (4326),
        // así que la geometría se relabela a SRID 0 solo para el cálculo:
        // las coordenadas lon/lat no cambian. MariaDB no tiene setter
        // ST_SRID(g, srid), de modo que el relabel se hace reconstruyendo
        // desde el WKB, que no lleva SRID.
        // Además ST_Centroid de un POINT devuelve NULL, así que para esos
        // casos se usan directamente ST_X/ST_Y.
        $geometriaPlana = 'ST_GeomFromWKB(ST_AsWKB(features.geometry), 0)';

        $features = Feature::query()
            ->select(
                'features.id',
                'features.nombre',
                'features.capa_id',
                DB::raw("COALESCE(ST_X(ST_Centroid($geometriaPlana)), ST_X($geometriaPlana)) AS lon"),
                DB::raw("COALESCE(ST_Y(ST_Centroid($geometriaPlana)), ST_Y($geometriaPlana)) AS lat"),
            )
            ->with('capa:id,slug,nombre,color,tipo')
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
