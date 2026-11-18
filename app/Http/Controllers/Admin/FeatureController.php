<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FeatureRequest;
use App\Http\Requests\ImportarGeoJsonRequest;
use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FeatureController extends Controller
{
    public function create(Capa $capa): View
    {
        $this->authorize('create', Feature::class);

        return view('admin.features.create', ['capa' => $capa, 'feature' => null]);
    }

    public function store(FeatureRequest $request, Capa $capa): RedirectResponse
    {
        $this->authorize('create', Feature::class);

        $feature = $capa->features()->create([
            'nombre' => $request->validated('nombre'),
            'geometry' => $request->validated('geometry'),
            'atributos' => $request->validated('atributos'),
        ]);

        return redirect()
            ->route('admin.capas.show', $capa)
            ->with('exito', "Feature «{$feature->nombre}» agregada a la capa.");
    }

    public function edit(Feature $feature): View
    {
        $this->authorize('update', $feature);

        $conGeometry = Feature::query()
            ->conGeometry()
            ->whereKey($feature->id)
            ->firstOrFail();

        return view('admin.features.edit', [
            'feature' => $feature,
            'capa' => $feature->capa,
            'geojson' => $conGeometry->geojson,
        ]);
    }

    public function update(FeatureRequest $request, Feature $feature): RedirectResponse
    {
        $this->authorize('update', $feature);

        $feature->update([
            'nombre' => $request->validated('nombre'),
            'geometry' => $request->validated('geometry'),
            'atributos' => $request->validated('atributos'),
        ]);

        return redirect()
            ->route('admin.capas.show', $feature->capa)
            ->with('exito', "Feature «{$feature->nombre}» actualizada.");
    }

    public function destroy(Feature $feature): RedirectResponse
    {
        $this->authorize('delete', $feature);

        $nombre = $feature->nombre;
        $feature->delete();

        return redirect()
            ->back()
            ->with('exito', "Feature «{$nombre}» eliminada.");
    }

    /**
     * Importa un GeoJSON (archivo o texto) a la capa indicada.
     */
    public function importar(ImportarGeoJsonRequest $request, Capa $capa): RedirectResponse
    {
        $this->authorize('create', Feature::class);

        $contenido = null;

        if ($request->hasFile('archivo')) {
            $contenido = $request->file('archivo')->get();
        } elseif ($request->filled('geojson')) {
            $contenido = (string) $request->input('geojson');
        }

        if ($contenido === null || trim($contenido) === '') {
            throw ValidationException::withMessages([
                'archivo' => 'Sube un archivo GeoJSON o pega su contenido.',
            ]);
        }

        $decoded = json_decode($contenido, true);

        if (! is_array($decoded) || ! isset($decoded['type'])) {
            throw ValidationException::withMessages([
                'archivo' => 'El contenido no es un GeoJSON válido.',
            ]);
        }

        $nuevas = $this->extraerFeatures($decoded);

        if ($nuevas === []) {
            throw ValidationException::withMessages([
                'archivo' => 'El GeoJSON no contiene features.',
            ]);
        }

        DB::transaction(function () use ($capa, $nuevas): void {
            foreach ($nuevas as $data) {
                $capa->features()->create([
                    'nombre' => $data['nombre'],
                    'geometry' => json_encode($data['geometry'], JSON_UNESCAPED_UNICODE),
                    'atributos' => $data['atributos'],
                ]);
            }
        });

        return redirect()
            ->route('admin.capas.show', $capa)
            ->with('exito', count($nuevas).' features importadas a «'.$capa->nombre.'».');
    }

    /**
     * Exporta la capa como descarga GeoJSON.
     */
    public function exportar(Capa $capa)
    {
        $this->authorize('view', $capa);

        $features = $capa->features()
            ->conGeometry()
            ->orderBy('id')
            ->get();

        $collection = [
            'type' => 'FeatureCollection',
            'name' => $capa->nombre,
            'crs' => ['type' => 'name', 'properties' => ['name' => 'EPSG:4326']],
            'features' => $features->map(fn (Feature $feature): array => [
                'type' => 'Feature',
                'id' => $feature->id,
                'properties' => [
                    'nombre' => $feature->nombre,
                    'capa' => $capa->nombre,
                    'atributos' => $feature->atributos ?? new \stdClass,
                ],
                'geometry' => json_decode((string) $feature->geojson, true),
            ])->values()->all(),
        ];

        $json = json_encode($collection, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return response($json, 200, [
            'Content-Type' => 'application/geo+json',
            'Content-Disposition' => 'attachment; filename="'.$capa->slug.'.geojson"',
        ]);
    }

    /**
     * Convierte un GeoJSON decodificado (FeatureCollection o Feature)
     * en una lista de datos listos para insertar.
     *
     * @param  array<string, mixed>  $decoded
     * @return array<int, array{nombre: string, geometry: array<string, mixed>, atributos: array<string, mixed> | null}>
     */
    private function extraerFeatures(array $decoded): array
    {
        if ($decoded['type'] === 'FeatureCollection') {
            return array_map(
                fn (array $f): array => $this->featureDe($f),
                $decoded['features'] ?? []
            );
        }

        if ($decoded['type'] === 'Feature') {
            return [$this->featureDe($decoded)];
        }

        throw ValidationException::withMessages([
            'archivo' => 'El GeoJSON debe ser un FeatureCollection o un Feature.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $f
     * @return array{nombre: string, geometry: array<string, mixed>, atributos: array<string, mixed> | null}
     */
    private function featureDe(array $f): array
    {
        $props = is_array($f['properties'] ?? null) ? $f['properties'] : [];

        $claveNombre = null;

        foreach (['nombre', 'name', 'nom_agem', 'nom_loc', 'nom_agee', 'NOM_CAB'] as $candidata) {
            if (isset($props[$candidata]) && is_string($props[$candidata]) && trim($props[$candidata]) !== '') {
                $claveNombre = $candidata;
                break;
            }
        }

        $nombre = $claveNombre !== null ? trim((string) $props[$claveNombre]) : 'Feature importada';

        $atributos = $props;

        if ($claveNombre !== null) {
            unset($atributos[$claveNombre]);
        }

        return [
            'nombre' => $nombre,
            'geometry' => $f['geometry'],
            'atributos' => $atributos === [] ? null : $atributos,
        ];
    }
}
