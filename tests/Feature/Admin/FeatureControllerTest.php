<?php

namespace Tests\Feature\Admin;

use App\Models\Capa;
use App\Models\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FeatureControllerTest extends TestCase
{
    use RefreshDatabase;

    private function capaConTipo(string $tipo = 'punto'): Capa
    {
        return Capa::factory()->create(['tipo' => $tipo, 'slug' => 'capa-prueba']);
    }

    private function geojsonPunto(float $lon, float $lat): string
    {
        return json_encode(['type' => 'Point', 'coordinates' => [$lon, $lat]]);
    }

    public function test_un_admin_puede_crear_una_feature(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = $this->capaConTipo();

        $respuesta = $this->actingAs($admin)->post("/admin/capas/{$capa->slug}/features", [
            'nombre' => 'Morelia',
            'geometry' => $this->geojsonPunto(-101.2, 19.7),
            'atributos' => ['Clave INEGI' => '16050'],
        ]);

        $feature = Feature::query()->first();

        $this->assertNotNull($feature);
        $this->assertSame('Morelia', $feature->nombre);
        $this->assertSame($capa->id, $feature->capa_id);
        $this->assertSame(['Clave INEGI' => '16050'], $feature->atributos);

        $respuesta->assertRedirect(route('admin.capas.show', $capa))
            ->assertSessionHas('exito');
    }

    public function test_la_geometria_guardada_se_recupera_como_geojson(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = $this->capaConTipo();

        $this->actingAs($admin)->post("/admin/capas/{$capa->slug}/features", [
            'nombre' => 'Uruapan',
            'geometry' => $this->geojsonPunto(-102.3, 19.4),
        ]);

        $conGeometry = Feature::query()->conGeometry()->first();

        $this->assertNotNull($conGeometry);

        $decodeado = json_decode((string) $conGeometry->geojson, true);

        $this->assertSame('Point', $decodeado['type']);
        $this->assertSame([-102.3, 19.4], $decodeado['coordinates']);
    }

    public function test_rechiena_una_geometry_que_no_sea_geojson(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = $this->capaConTipo();

        $this->actingAs($admin)
            ->post("/admin/capas/{$capa->slug}/features", [
                'nombre' => 'Mala',
                'geometry' => 'esto no es geojson',
            ])
            ->assertSessionHasErrors('geometry');

        $this->assertDatabaseCount('features', 0);
    }

    public function test_rechiena_el_alta_sin_nombre(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = $this->capaConTipo();

        $this->actingAs($admin)
            ->post("/admin/capas/{$capa->slug}/features", [
                'geometry' => $this->geojsonPunto(-101.2, 19.7),
            ])
            ->assertSessionHasErrors('nombre');
    }

    public function test_un_usuario_no_admin_no_puede_crear_features(): void
    {
        $usuario = User::factory()->create();
        $capa = $this->capaConTipo();

        $this->actingAs($usuario)
            ->post("/admin/capas/{$capa->slug}/features", [
                'nombre' => 'Intrusa',
                'geometry' => $this->geojsonPunto(-101.2, 19.7),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('features', 0);
    }

    public function test_un_admin_puede_actualizar_una_feature(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = $this->capaConTipo();
        $feature = Feature::factory()->for($capa)->create([
            'nombre' => 'Antiguo',
            'geometry' => $this->geojsonPunto(-101.5, 19.5),
        ]);

        $respuesta = $this->actingAs($admin)->put("/admin/features/{$feature->id}", [
            'nombre' => 'Actualizado',
            'geometry' => $this->geojsonPunto(-101.3, 19.3),
            'atributos' => ['nuevo' => 'si'],
        ]);

        $feature->refresh();

        $this->assertSame('Actualizado', $feature->nombre);
        $this->assertSame(['nuevo' => 'si'], $feature->atributos);

        $conGeometry = Feature::query()->conGeometry()->whereKey($feature->id)->first();
        $decodeado = json_decode((string) $conGeometry->geojson, true);

        $this->assertSame([-101.3, 19.3], $decodeado['coordinates']);

        $respuesta->assertRedirect(route('admin.capas.show', $capa));
    }

    public function test_un_admin_puede_eliminar_una_feature(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = $this->capaConTipo();
        $feature = Feature::factory()->for($capa)->create(['nombre' => 'Borrable']);

        $this->actingAs($admin)
            ->delete("/admin/features/{$feature->id}")
            ->assertSessionHas('exito');

        $this->assertModelMissing($feature);
    }

    public function test_un_admin_puede_importar_un_featurecollection(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = $this->capaConTipo();

        $geojson = json_encode([
            'type' => 'FeatureCollection',
            'features' => [
                [
                    'type' => 'Feature',
                    'properties' => ['nombre' => 'Morelia', 'pob' => 1000],
                    'geometry' => ['type' => 'Point', 'coordinates' => [-101.2, 19.7]],
                ],
                [
                    'type' => 'Feature',
                    'properties' => ['nombre' => 'Uruapan', 'pob' => 2000],
                    'geometry' => ['type' => 'Point', 'coordinates' => [-102.3, 19.4]],
                ],
            ],
        ]);

        $respuesta = $this->actingAs($admin)->post("/admin/capas/{$capa->slug}/features/importar", [
            'geojson' => $geojson,
        ]);

        $this->assertDatabaseCount('features', 2);
        $this->assertDatabaseHas('features', ['nombre' => 'Morelia']);
        $this->assertDatabaseHas('features', ['nombre' => 'Uruapan']);

        $morelia = Feature::query()->where('nombre', 'Morelia')->first();
        $this->assertSame(['pob' => 1000], $morelia->atributos);

        $respuesta->assertRedirect(route('admin.capas.show', $capa))
            ->assertSessionHas('exito');
    }

    public function test_un_admin_puede_importar_desde_un_archivo(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = $this->capaConTipo();

        $contenido = json_encode([
            'type' => 'FeatureCollection',
            'features' => [[
                'type' => 'Feature',
                'properties' => ['name' => 'Zamora'],
                'geometry' => ['type' => 'Point', 'coordinates' => [-101.9, 19.9]],
            ]],
        ]);

        $archivo = UploadedFile::fake()->createWithContent('datos.geojson', $contenido);

        $this->actingAs($admin)
            ->post("/admin/capas/{$capa->slug}/features/importar", ['archivo' => $archivo])
            ->assertRedirect(route('admin.capas.show', $capa));

        $this->assertDatabaseHas('features', ['nombre' => 'Zamora']);
    }

    public function test_rechiena_importar_sin_contenido(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = $this->capaConTipo();

        $this->actingAs($admin)
            ->post("/admin/capas/{$capa->slug}/features/importar", [])
            ->assertSessionHasErrors('archivo');

        $this->assertDatabaseCount('features', 0);
    }

    public function test_rechiena_importar_contenido_que_no_sea_geojson(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = $this->capaConTipo();

        $this->actingAs($admin)
            ->post("/admin/capas/{$capa->slug}/features/importar", ['geojson' => 'hola mundo'])
            ->assertSessionHasErrors('archivo');

        $this->assertDatabaseCount('features', 0);
    }

    public function test_un_admin_puede_exportar_la_capa_como_geojson(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = Capa::factory()->create(['nombre' => 'Cabeceras', 'slug' => 'cabeceras', 'tipo' => 'punto']);
        Feature::factory()->for($capa)->create([
            'nombre' => 'Morelia',
            'geometry' => $this->geojsonPunto(-101.2, 19.7),
        ]);

        $respuesta = $this->actingAs($admin)
            ->get("/admin/capas/{$capa->slug}/features/exportar")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/geo+json');

        $this->assertStringContainsString('attachment', (string) $respuesta->headers->get('Content-Disposition'));
        $this->assertStringContainsString('cabeceras.geojson', (string) $respuesta->headers->get('Content-Disposition'));

        $coleccion = json_decode($respuesta->getContent(), true);

        $this->assertSame('FeatureCollection', $coleccion['type']);
        $this->assertSame(1, count($coleccion['features']));
        $this->assertSame('Morelia', $coleccion['features'][0]['properties']['nombre']);
        $this->assertSame('Point', $coleccion['features'][0]['geometry']['type']);
    }

    public function test_un_usuario_no_admin_no_puede_exportar(): void
    {
        $usuario = User::factory()->create();
        $capa = $this->capaConTipo();

        $this->actingAs($usuario)
            ->get("/admin/capas/{$capa->slug}/features/exportar")
            ->assertForbidden();
    }
}
