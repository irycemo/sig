<?php

namespace Tests\Feature\Console;

use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportarCapaGisTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function metaPuntos(): array
    {
        return [
            'name' => 'Cabeceras municipales',
            'geometryType' => 'esriGeometryPoint',
            'capabilities' => 'Map,Query,Data',
            'description' => 'Asiento de los ayuntamientos.',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function elementosPuntos(): array
    {
        return [
            [
                'attributes' => ['OBJECTID' => 1, 'NOM_CAB' => 'Morelia', 'POB' => 100],
                'geometry' => ['x' => -101.2, 'y' => 19.7],
            ],
            [
                'attributes' => ['OBJECTID' => 2, 'NOM_CAB' => 'Uruapan', 'POB' => 50],
                'geometry' => ['x' => -102.06, 'y' => 19.42],
            ],
        ];
    }

    /**
     * Simula un FeatureServer con metadata, IDs y elementos.
     *
     * @param  array<string, mixed>  $meta
     * @param  array<int, array<string, mixed>>  $elementos
     * @param  array<int, int>  $ids
     */
    private function simularServicio(array $meta, array $elementos, array $ids): void
    {
        Http::fake(function (Request $request) use ($meta, $elementos, $ids) {
            $consulta = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $consulta);

            if (! str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), '/query')) {
                return Http::response($meta);
            }

            if (($consulta['returnIdsOnly'] ?? null) === 'true') {
                return Http::response(['objectIdFieldName' => 'OBJECTID', 'objectIds' => $ids]);
            }

            if (($consulta['returnCountOnly'] ?? null) === 'true') {
                return Http::response(['count' => count($elementos)]);
            }

            $filtrados = $elementos;

            if (preg_match('/IN \(([\d,]+)\)/', (string) ($consulta['where'] ?? ''), $coincidencia)) {
                $pedidos = array_map('intval', explode(',', $coincidencia[1]));

                $filtrados = array_values(array_filter(
                    $elementos,
                    fn (array $elemento): bool => in_array((int) ($elemento['attributes']['OBJECTID'] ?? 0), $pedidos, true)
                ));
            }

            return Http::response([
                'geometryType' => $meta['geometryType'],
                'spatialReference' => ['wkid' => 4326],
                'features' => $filtrados,
            ]);
        });
    }

    public function test_inspecciona_el_servicio_sin_escribir_nada(): void
    {
        $this->simularServicio($this->metaPuntos(), $this->elementosPuntos(), [1, 2]);

        $this->artisan('gis:importar', [
            'origen' => 'https://ejemplo.test/FeatureServer/0',
            '--inspeccionar' => true,
        ])
            ->expectsOutputToContain('Cabeceras municipales')
            ->expectsOutputToContain('esriGeometryPoint')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseCount('capas', 0);
        $this->assertDatabaseCount('features', 0);
    }

    public function test_importa_puntos_desde_un_feature_server(): void
    {
        $this->simularServicio($this->metaPuntos(), $this->elementosPuntos(), [1, 2]);

        $this->artisan('gis:importar', [
            'origen' => 'https://ejemplo.test/FeatureServer/0',
            '--nombre' => 'Cabeceras de prueba',
            '--atributos' => 'todos',
        ])
            ->expectsOutputToContain('2 elementos')
            ->assertExitCode(Command::SUCCESS);

        $capa = Capa::query()->where('slug', 'cabeceras-de-prueba')->firstOrFail();

        $this->assertSame('punto', $capa->tipo);
        $this->assertSame('Asiento de los ayuntamientos.', $capa->descripcion);
        $this->assertSame(2, $capa->features()->count());

        $morelia = Feature::query()->conGeometry()->where('nombre', 'Morelia')->firstOrFail();

        $this->assertSame(
            ['type' => 'Point', 'coordinates' => [-101.2, 19.7]],
            json_decode((string) $morelia->geojson, true)
        );
        $this->assertSame(100, $morelia->atributos['POB']);
        $this->assertArrayNotHasKey('NOM_CAB', $morelia->atributos);

        $srid = DB::selectOne('SELECT ST_SRID(geometry) AS srid FROM features LIMIT 1')->srid;
        $this->assertSame(4326, (int) $srid);
    }

    public function test_permite_crear_la_capa_oculta_por_defecto(): void
    {
        $this->simularServicio($this->metaPuntos(), $this->elementosPuntos(), [1, 2]);

        $this->artisan('gis:importar', [
            'origen' => 'https://ejemplo.test/FeatureServer/0',
            '--nombre' => 'Capa oculta',
            '--visible' => 0,
        ])->assertExitCode(Command::SUCCESS);

        $capa = Capa::query()->where('slug', 'capa-oculta')->firstOrFail();

        $this->assertFalse($capa->visible_por_defecto);
    }

    public function test_marca_la_capa_para_carga_por_viewport(): void
    {
        $this->simularServicio($this->metaPuntos(), $this->elementosPuntos(), [1, 2]);

        $this->artisan('gis:importar', [
            'origen' => 'https://ejemplo.test/FeatureServer/0',
            '--nombre' => 'Predios',
            '--viewport' => true,
            '--zoom-minimo' => 15,
        ])->assertExitCode(Command::SUCCESS);

        $capa = Capa::query()->where('slug', 'predios')->firstOrFail();

        $this->assertTrue($capa->carga_por_viewport);
        $this->assertSame(15, $capa->zoom_minimo);
    }

    public function test_importa_en_varios_lotes_sin_perder_elementos(): void
    {
        $elementos = [];
        $ids = [];

        foreach (range(1, 450) as $numero) {
            $elementos[] = [
                'attributes' => ['OBJECTID' => $numero, 'NOM_CAB' => "Punto {$numero}"],
                'geometry' => ['x' => -101 - ($numero / 1000), 'y' => 19 + ($numero / 1000)],
            ];
            $ids[] = $numero;
        }

        $this->simularServicio($this->metaPuntos(), $elementos, $ids);

        $this->artisan('gis:importar', [
            'origen' => 'https://ejemplo.test/FeatureServer/0',
            '--nombre' => 'Capa por lotes',
        ])
            ->expectsOutputToContain('450 elementos')
            ->assertExitCode(Command::SUCCESS);

        $capa = Capa::query()->where('slug', 'capa-por-lotes')->firstOrFail();

        $this->assertSame(450, $capa->features()->count());
        $this->assertSame(450, $capa->features()->distinct()->count('nombre'));
    }

    public function test_descarta_atributos_vacios_o_rellenos_de_espacios(): void
    {
        $elementos = $this->elementosPuntos();
        $elementos[0]['attributes']['DESCRIPCION'] = '   ';
        $elementos[0]['attributes']['SIN_VALOR'] = null;

        $this->simularServicio($this->metaPuntos(), $elementos, [1, 2]);

        $this->artisan('gis:importar', [
            'origen' => 'https://ejemplo.test/FeatureServer/0',
            '--nombre' => 'Con vacíos',
            '--atributos' => 'todos',
        ])->assertExitCode(Command::SUCCESS);

        $feature = Feature::query()->where('nombre', 'Morelia')->firstOrFail();

        $this->assertSame(100, $feature->atributos['POB']);
        $this->assertArrayNotHasKey('DESCRIPCION', $feature->atributos);
        $this->assertArrayNotHasKey('SIN_VALOR', $feature->atributos);
    }

    public function test_antepone_el_prefijo_de_nombre(): void
    {
        $this->simularServicio($this->metaPuntos(), $this->elementosPuntos(), [1, 2]);

        $this->artisan('gis:importar', [
            'origen' => 'https://ejemplo.test/FeatureServer/0',
            '--nombre' => 'Con prefijo',
            '--prefijo-nombre' => 'Manzana ',
        ])->assertExitCode(Command::SUCCESS);

        $this->assertSame('Manzana Morelia', Feature::query()->where('id', '>', 0)->orderBy('id')->firstOrFail()->nombre);
    }

    public function test_convierte_poligonos_de_arcgis_conservando_los_huecos(): void
    {
        $exterior = [[0, 0], [0, 10], [10, 10], [10, 0], [0, 0]];
        $hueco = [[2, 2], [4, 2], [4, 4], [2, 4], [2, 2]];

        $this->simularServicio(
            [
                'name' => 'Municipios',
                'geometryType' => 'esriGeometryPolygon',
                'capabilities' => 'Map,Query,Data',
            ],
            [[
                'attributes' => ['OBJECTID' => 1, 'NOM_MUN' => 'Morelia'],
                'geometry' => ['rings' => [$exterior, $hueco]],
            ]],
            [1]
        );

        $this->artisan('gis:importar', [
            'origen' => 'https://ejemplo.test/MapServer/3',
            '--nombre' => 'Municipios de prueba',
        ])->assertExitCode(Command::SUCCESS);

        $feature = Feature::query()->conGeometry()->firstOrFail();
        $geometria = json_decode((string) $feature->geojson, true);

        $this->assertSame('MultiPolygon', $geometria['type']);
        $this->assertCount(1, $geometria['coordinates']);
        $this->assertCount(2, $geometria['coordinates'][0], 'el anillo exterior debe conservar su hueco');
    }

    public function test_no_toca_nada_si_la_capa_existe_y_no_se_pide_reemplazo(): void
    {
        $capa = Capa::factory()->puntos()->create([
            'nombre' => 'Cabeceras de prueba',
            'slug' => 'cabeceras-de-prueba',
        ]);
        Feature::factory()->for($capa)->create();

        $this->simularServicio($this->metaPuntos(), $this->elementosPuntos(), [1, 2]);

        $this->artisan('gis:importar', [
            'origen' => 'https://ejemplo.test/FeatureServer/0',
            '--nombre' => 'Cabeceras de prueba',
        ])->assertExitCode(Command::FAILURE);

        $this->assertSame(1, $capa->features()->count());
    }

    public function test_reemplaza_los_elementos_cuando_se_pide(): void
    {
        $capa = Capa::factory()->poligonos()->create([
            'nombre' => 'Cabeceras de prueba',
            'slug' => 'cabeceras-de-prueba',
        ]);
        Feature::factory()->for($capa)->create();

        $this->simularServicio($this->metaPuntos(), $this->elementosPuntos(), [1, 2]);

        $this->artisan('gis:importar', [
            'origen' => 'https://ejemplo.test/FeatureServer/0',
            '--nombre' => 'Cabeceras de prueba',
            '--reemplazar' => true,
        ])->assertExitCode(Command::SUCCESS);

        $capa->refresh();

        $this->assertSame('punto', $capa->tipo);
        $this->assertSame(2, $capa->features()->count());
    }

    public function test_importa_un_archivo_geojson_local(): void
    {
        $ruta = sys_get_temp_dir().'/importar-'.uniqid().'.geojson';

        file_put_contents($ruta, json_encode([
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'type' => 'Feature',
                    'properties' => ['name' => 'Punto uno', 'clave' => 'A'],
                    'geometry' => ['type' => 'Point', 'coordinates' => [-100.5, 18.5]],
                ],
            ],
        ]));

        try {
            $this->artisan('gis:importar', [
                'origen' => $ruta,
                '--nombre' => 'Desde archivo',
            ])->assertExitCode(Command::SUCCESS);
        } finally {
            unlink($ruta);
        }

        $feature = Feature::query()->conGeometry()->firstOrFail();

        $this->assertSame('Punto uno', $feature->nombre);
        $this->assertNull($feature->atributos);
        $this->assertSame(
            ['type' => 'Point', 'coordinates' => [-100.5, 18.5]],
            json_decode((string) $feature->geojson, true)
        );
    }

    public function test_rechaza_una_url_que_no_es_de_arcgis(): void
    {
        $this->artisan('gis:importar', ['origen' => 'https://ejemplo.test/algo'])
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('capas', 0);
    }

    public function test_rechaza_formatos_que_necesitan_exportacion_previa(): void
    {
        $this->artisan('gis:importar', ['origen' => '/tmp/capa.gdb'])
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('capas', 0);
    }
}
