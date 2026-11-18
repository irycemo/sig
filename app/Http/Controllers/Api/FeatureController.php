<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IdentifyRequest;
use App\Http\Resources\FeatureGeoJson;
use App\Http\Resources\FeatureGeoJsonCollection;
use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeatureController extends Controller
{
    /**
     * GeoJSON FeatureCollection de una capa, opcionalmente recortado por bbox.
     */
    public function geoJson(Request $request, Capa $capa): JsonResponse
    {
        $validated = $request->validate([
            'bbox' => ['nullable', 'string', 'regex:/^-?\d+(\.\d+)?,-?\d+(\.\d+)?,-?\d+(\.\d+)?,-?\d+(\.\d+)?$/'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ]);

        $query = Feature::query()
            ->whereBelongsTo($capa)
            ->conGeometry()
            ->orderBy('features.id');

        if (isset($validated['bbox'])) {
            [$minx, $miny, $maxx, $maxy] = array_map('floatval', explode(',', $validated['bbox']));

            $envelope = json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [$minx, $miny],
                    [$maxx, $miny],
                    [$maxx, $maxy],
                    [$minx, $maxy],
                    [$minx, $miny],
                ]],
            ]);

            $query->whereRaw(
                'ST_Intersects(features.geometry, ST_SRID(ST_GeomFromGeoJSON(?), 4326))',
                [$envelope]
            );
        }

        $features = $query->limit((int) ($validated['limit'] ?? 5000))->get();

        return response()
            ->json(new FeatureGeoJsonCollection($features))
            ->header('Content-Type', 'application/geo+json');
    }

    /**
     * Detalle de una feature con su geometria en GeoJSON.
     */
    public function show(Feature $feature): JsonResponse
    {
        $feature->load('capa');

        $conGeometry = Feature::query()
            ->conGeometry()
            ->whereKey($feature->getKey())
            ->first();

        $conGeometry?->setRelation('capa', $feature->capa);

        return response()
            ->json(new FeatureGeoJsonCollection(collect([$conGeometry])))
            ->header('Content-Type', 'application/geo+json');
    }

    /**
     * Identify: devuelve las features visibles en el clic, ordenadas por
     * especificidad (punto > linea > poligono).
     *
     * Los polígonos se comparan por contención y los puntos/líneas por
     * distancia, con una tolerancia en metros derivada del zoom del mapa.
     *
     * Se trabaja en dos fases: primero solo IDs (filas ligeras) para no
     * desbordar el sort buffer con geometrías grandes en el ORDER BY, y
     * después se cargan los detalles completos en el mismo orden.
     */
    public function identify(IdentifyRequest $request): JsonResponse
    {
        $lon = (float) $request->validated('lon');
        $lat = (float) $request->validated('lat');
        $zoom = (int) ($request->validated('zoom') ?? 12);

        $puntoJson = json_encode(['type' => 'Point', 'coordinates' => [$lon, $lat]]);
        $toleranciaMetros = $this->toleranciaEnMetros($lat, $zoom);

        $ids = collect();

        foreach (['punto', 'linea', 'poligono'] as $tipo) {
            $ids = $ids->concat(
                Feature::query()
                    ->join('capas', 'capas.id', '=', 'features.capa_id')
                    ->where('capas.tipo', $tipo)
                    ->select('features.id')
                    ->when(
                        $tipo === 'poligono',
                        fn ($q) => $q->whereRaw('ST_Intersects(features.geometry, ST_SRID(ST_GeomFromGeoJSON(?), 4326))', [$puntoJson]),
                        fn ($q) => $q->whereRaw('ST_Distance(features.geometry, ST_SRID(ST_GeomFromGeoJSON(?), 4326)) <= ?', [$puntoJson, $toleranciaMetros]),
                    )
                    ->orderBy('features.id')
                    ->limit(100)
                    ->pluck('features.id')
            );
        }

        $ids = $ids->slice(0, 100)->values();

        $features = $ids->isEmpty()
            ? collect()
            : Feature::query()
                ->with('capa')
                ->conGeometry()
                ->whereIn('features.id', $ids->all())
                ->get()
                ->sortBy(fn (Feature $feature): int => $ids->search($feature->getKey()))
                ->values();

        return response()->json([
            'coordenadas' => ['lon' => $lon, 'lat' => $lat],
            'features' => $features->map(fn (Feature $feature) => (new FeatureGeoJson($feature))->resolve()),
        ]);
    }

    /**
     * Convierte el radio de clic (~10 píxeles) a metros sobre el terreno
     * según la latitud y el zoom, usando la fórmula de Web Mercator.
     */
    private function toleranciaEnMetros(float $lat, int $zoom): float
    {
        $metrosPorPixel = 156543.03392 * cos(deg2rad($lat)) / (2 ** $zoom);

        return round(10 * $metrosPorPixel, 2);
    }
}
