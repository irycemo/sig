<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IdentifyRequest;
use App\Http\Resources\FeatureGeoJsonCollection;
use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeatureController extends Controller
{
    /** Metros aproximados por grado de latitud. */
    private const METROS_POR_GRADO = 111320;

    /**
     * GeoJSON FeatureCollection de una capa, opcionalmente recortado por bbox.
     *
     * Se emite en streaming y con cursor: decodificar todas las geometrías a
     * arreglos PHP agota la memoria en capas grandes (sectores son ~28 MB).
     * La geometría ya viene como texto GeoJSON desde ST_AsGeoJSON, así que se
     * escribe tal cual y sólo se codifican las propiedades.
     */
    public function geoJson(Request $request, Capa $capa): StreamedResponse
    {
        $validated = $request->validate([
            'bbox' => ['nullable', 'string', 'regex:/^-?\d+(\.\d+)?,-?\d+(\.\d+)?,-?\d+(\.\d+)?,-?\d+(\.\d+)?$/'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'offset' => ['nullable', 'integer', 'min:0'],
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
                'ST_Intersects(features.geometry, ST_GeomFromGeoJSON(?, 1, 4326))',
                [$envelope]
            );
        }

        $query->offset((int) ($validated['offset'] ?? 0))
            ->limit((int) ($validated['limit'] ?? 5000));

        return response()->stream(
            fn () => $this->emitirGeoJson($query->cursor(), $capa->slug),
            200,
            ['Content-Type' => 'application/geo+json', 'X-Accel-Buffering' => 'no'],
        );
    }

    /**
     * @param  iterable<int, Feature>  $features
     */
    private function emitirGeoJson(iterable $features, string $capaSlug): void
    {
        echo '{"type":"FeatureCollection","features":[';

        $primero = true;

        foreach ($features as $feature) {
            if (! $primero) {
                echo ',';
            }

            $primero = false;

            echo '{"type":"Feature","id":'.$feature->getKey()
                .',"properties":'.json_encode([
                    'capa' => $capaSlug,
                    'nombre' => $feature->nombre,
                    'atributos' => $feature->atributos ?? new \stdClass,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                .',"geometry":'.($feature->geojson ?? 'null').'}';
        }

        echo ']}';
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
     * ST_Distance sobre SRID 4326 devuelve grados en MariaDB (no reproyecta
     * a metros), así que la tolerancia se convierte a grados antes de
     * compararla.
     *
     * ST_Distance no puede usar el índice espacial y calcularlo contra los
     * multipolígonos grandes cuesta segundos, así que primero se acota por
     * capa (nunca se mide distancia a polígonos) y por la envolvente del
     * clic, que sí aprovecha el índice espacial.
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
        $slugsCapas = $request->validated('layers');

        $puntoJson = json_encode(['type' => 'Point', 'coordinates' => [$lon, $lat]]);
        $toleranciaGrados = $this->toleranciaEnMetros($lat, $zoom) / self::METROS_POR_GRADO;
        $envolventeJson = $this->envolventeGeoJson($lon, $lat, $toleranciaGrados);

        $capasPorTipo = Capa::query()
            ->select('id', 'tipo')
            ->when($slugsCapas !== null, fn ($query) => $query->whereIn('slug', $slugsCapas))
            ->get()
            ->groupBy('tipo');

        $ids = collect();

        foreach (['punto', 'linea', 'poligono'] as $tipo) {
            $capaIds = $capasPorTipo->get($tipo)?->pluck('id')->all() ?? [];

            if ($capaIds === []) {
                continue;
            }

            $ids = $ids->concat(
                Feature::query()
                    ->whereIn('features.capa_id', $capaIds)
                    ->select('features.id')
                    ->when(
                        $tipo === 'poligono',
                        fn ($q) => $q->whereRaw('ST_Intersects(features.geometry, ST_GeomFromGeoJSON(?, 1, 4326))', [$puntoJson]),
                        fn ($q) => $q
                            ->whereRaw('ST_Intersects(features.geometry, ST_GeomFromGeoJSON(?, 1, 4326))', [$envolventeJson])
                            ->whereRaw('ST_Distance(features.geometry, ST_GeomFromGeoJSON(?, 1, 4326)) <= ?', [$puntoJson, $toleranciaGrados]),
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
                ->sinGeometria()
                ->whereIn('features.id', $ids->all())
                ->get()
                ->sortBy(fn (Feature $feature): int => $ids->search($feature->getKey()))
                ->values();

        return response()->json([
            'coordenadas' => ['lon' => $lon, 'lat' => $lat],
            'features' => $features->map(fn (Feature $feature): array => [
                'type' => 'Feature',
                'id' => $feature->getKey(),
                'properties' => [
                    'capa' => $feature->capa?->slug,
                    'nombre' => $feature->nombre,
                    'atributos' => $feature->atributos ?? new \stdClass,
                ],
            ]),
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

    /**
     * Envolvente cuadrada alrededor del clic, en grados, para que la
     * búsqueda por distancia pueda apoyarse en el índice espacial.
     */
    private function envolventeGeoJson(float $lon, float $lat, float $toleranciaGrados): string
    {
        return json_encode([
            'type' => 'Polygon',
            'coordinates' => [[
                [$lon - $toleranciaGrados, $lat - $toleranciaGrados],
                [$lon + $toleranciaGrados, $lat - $toleranciaGrados],
                [$lon + $toleranciaGrados, $lat + $toleranciaGrados],
                [$lon - $toleranciaGrados, $lat + $toleranciaGrados],
                [$lon - $toleranciaGrados, $lat - $toleranciaGrados],
            ]],
        ]);
    }
}
