<?php

namespace Database\Seeders;

use App\Models\Capa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class InegiMichoacanSeeder extends Seeder
{
    /**
     * Espejo abierto de geometrías INEGI (Marco Geoestadístico 2025).
     */
    private const INEGI_GITHUB = 'https://raw.githubusercontent.com/MacWilliXD/INEGI-geojson/main';

    /**
     * Servicio ArcGIS público (SEMARNAT/INFOTECA) de cabeceras municipales.
     */
    private const SEMARNAT_CABECERAS = 'https://gisviewer.semarnat.gob.mx/ArcGIS/rest/services/INFOTECA/MapaBase/MapServer/21/query'
        .'?where=NOM_ENT+LIKE+%27Micho%25%27'
        .'&outFields=NOM_ENT,NOM_MUN,NOM_CAB,C_EML'
        .'&resultRecordCount=250'
        .'&f=json';

    public function run(): void
    {
        $this->command?->info('Importando límite del Estado de Michoacán...');
        $this->importEstado();

        $this->command?->info('Importando municipios de Michoacán...');
        $this->importMunicipios();

        $this->command?->info('Importando cabeceras municipales...');
        $this->importCabeceras();

        Log::info('InegiMichoacanSeeder completado');
    }

    private function importEstado(): void
    {
        $geojson = $this->fetchJson(self::INEGI_GITHUB.'/Estados-OLD/AGEE_16.geojson');

        $feature = collect($geojson['features'])
            ->firstWhere(fn (array $f): bool => $f['properties']['cvegeo'] === '16');

        if ($feature === null) {
            throw new \RuntimeException('Michoacán no encontrado en AGEE_16.geojson');
        }

        $props = $feature['properties'];

        $this->replaceCapa([
            'nombre' => 'Límite del Estado de Michoacán',
            'slug' => 'estado-michoacan',
            'tipo' => 'poligono',
            'color' => '#1e40af',
            'orden' => 1,
            'visible_por_defecto' => true,
            'fuente' => 'INEGI · Marco Geoestadístico 2025',
            'descripcion' => 'Límite territorial del Estado de Michoacán de Ocampo.',
        ], [
            [
                'nombre' => $props['nom_agee'],
                'geometry' => $feature['geometry'],
                'atributos' => [
                    'Entidad' => $props['nom_agee'],
                    'Clave INEGI' => $props['cvegeo'],
                    'Población' => (int) $props['pob'],
                    'Viviendas' => (int) $props['viv'],
                ],
            ],
        ]);
    }

    private function importMunicipios(): void
    {
        $geojson = $this->fetchJson(self::INEGI_GITHUB.'/geojson_descargas/AGEM_16.geojson');

        $features = collect($geojson['features'])->map(fn (array $f): array => [
            'nombre' => $f['properties']['nom_agem'],
            'geometry' => $f['geometry'],
            'atributos' => [
                'Clave INEGI' => $f['properties']['cvegeo'],
                'Población' => (int) $f['properties']['pob'],
                'Viviendas' => (int) $f['properties']['viv'],
                'Población masculina' => (int) $f['properties']['pob_mas'],
                'Población femenina' => (int) $f['properties']['pob_fem'],
            ],
        ])->values()->all();

        if (count($features) !== 113) {
            Log::warning('Se esperaban 113 municipios, se encontraron '.count($features));
        }

        $this->replaceCapa([
            'nombre' => 'Municipios de Michoacán',
            'slug' => 'municipios-michoacan',
            'tipo' => 'poligono',
            'color' => '#0ea5e9',
            'orden' => 2,
            'visible_por_defecto' => true,
            'fuente' => 'INEGI · Marco Geoestadístico 2025',
            'descripcion' => 'División municipal del Estado de Michoacán (113 municipios) con población y viviendas.',
        ], $features);
    }

    private function importCabeceras(): void
    {
        $response = $this->fetchJson(self::SEMARNAT_CABECERAS);

        $features = collect($response['features'])->map(function (array $f): array {
            return [
                'nombre' => $f['attributes']['NOM_CAB'],
                'geometry' => [
                    'type' => 'Point',
                    'coordinates' => [$f['geometry']['x'], $f['geometry']['y']],
                ],
                'atributos' => [
                    'Entidad' => $f['attributes']['NOM_ENT'],
                    'Municipio' => $f['attributes']['NOM_MUN'],
                    'Cabecera municipal' => $f['attributes']['NOM_CAB'],
                    'Clave INEGI (EML)' => $f['attributes']['C_EML'],
                ],
            ];
        })->values()->all();

        $this->replaceCapa([
            'nombre' => 'Cabeceras municipales de Michoacán',
            'slug' => 'cabeceras-municipales',
            'tipo' => 'punto',
            'color' => '#f59e0b',
            'orden' => 3,
            'visible_por_defecto' => true,
            'fuente' => 'SEMARNAT · INFOTECA (datos INEGI)',
            'descripcion' => 'Asiento de cada uno de los 113 ayuntamientos del estado.',
        ], $features);
    }

    /**
     * Crea o reemplaza una capa y sus features de forma idempotente.
     *
     * @param  array<string, mixed>  $capaData
     * @param  array<int, array{nombre: string, geometry: array<string, mixed>, atributos: array<string, mixed>}>  $features
     */
    private function replaceCapa(array $capaData, array $features): void
    {
        DB::transaction(function () use ($capaData, $features): void {
            $capa = Capa::query()->where('slug', $capaData['slug'])->first();

            if ($capa !== null) {
                $capa->features()->delete();
                $capa->fill($capaData)->save();
            } else {
                $capa = Capa::query()->create($capaData);
            }

            foreach ($features as $data) {
                $capa->features()->create([
                    'nombre' => $data['nombre'],
                    'geometry' => json_encode($data['geometry'], JSON_UNESCAPED_UNICODE),
                    'atributos' => $data['atributos'],
                ]);
            }

            $this->command?->info("  ✔ {$capa->nombre}: {$capa->features()->count()} features");
        });
    }

    /**
     * Descarga (una sola vez) un recurso JSON y lo sirve desde caché local.
     */
    private function fetchJson(string $url): array
    {
        $path = storage_path('app/inegi/'.md5($url).'.json');

        if (! is_file($path)) {
            $response = Http::timeout(300)
                ->withHeaders(['User-Agent' => 'SIG Michoacán (seeder)'])
                ->get($url);

            $response->throw();

            $body = (string) $response->body();
            json_decode($body, true);

            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }

            file_put_contents($path, $body);
        }

        return json_decode((string) file_get_contents($path), true);
    }
}
