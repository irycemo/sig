<?php

namespace Tests\Feature\Api;

use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeatureControllerTest extends TestCase
{
    use RefreshDatabase;

    private function puntoEn(float $lon, float $lat): string
    {
        return json_encode([
            'type' => 'Point',
            'coordinates' => [$lon, $lat],
        ]);
    }

    public function test_devuelve_geojson_de_la_capa(): void
    {
        $capa = Capa::factory()->create(['slug' => 'puntos', 'tipo' => 'punto']);
        $mas = Feature::factory()->for($capa)->create([
            'nombre' => 'Morelia',
            'geometry' => $this->puntoEn(-101.2, 19.7),
        ]);
        Feature::factory()->for($capa)->create([
            'nombre' => 'Uruapan',
            'geometry' => $this->puntoEn(-102.3, 19.4),
        ]);

        $respuesta = $this->getJson("/api/capas/{$capa->slug}/features");

        $respuesta->assertOk()
            ->assertHeader('Content-Type', 'application/geo+json')
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonCount(2, 'features')
            ->assertJsonPath('features.0.properties.nombre', 'Morelia')
            ->assertJsonPath('features.0.geometry.type', 'Point')
            ->assertJsonPath('features.0.geometry.coordinates', [-101.2, 19.7])
            ->assertJsonPath('features.0.properties.capa', 'puntos');

        $this->assertModelExists($mas);
    }

    public function test_pagina_las_features_con_limit_y_offset(): void
    {
        $capa = Capa::factory()->create(['slug' => 'puntos', 'tipo' => 'punto']);

        foreach (range(1, 3) as $numero) {
            Feature::factory()->for($capa)->create([
                'nombre' => "Punto {$numero}",
                'geometry' => $this->puntoEn(-101.2 - $numero, 19.7),
            ]);
        }

        $this->getJson("/api/capas/{$capa->slug}/features?limit=2&offset=2")
            ->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.nombre', 'Punto 3');
    }

    public function test_rechaza_un_offset_negativo_con_422(): void
    {
        Capa::factory()->create(['slug' => 'puntos', 'tipo' => 'punto']);

        $this->getJson('/api/capas/puntos/features?offset=-1')
            ->assertStatus(422)
            ->assertJsonValidationErrors('offset');
    }

    public function test_recorta_las_features_por_bbox(): void
    {
        $capa = Capa::factory()->create(['slug' => 'puntos', 'tipo' => 'punto']);
        Feature::factory()->for($capa)->create([
            'nombre' => 'Dentro',
            'geometry' => $this->puntoEn(-101.5, 19.5),
        ]);
        Feature::factory()->for($capa)->create([
            'nombre' => 'Fuera',
            'geometry' => $this->puntoEn(-103.9, 18.1),
        ]);

        $respuesta = $this->getJson("/api/capas/{$capa->slug}/features?bbox=-101.6,19.4,-101.4,19.6");

        $respuesta->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.nombre', 'Dentro');
    }

    public function test_rechiena_bbox_invalida_con_422(): void
    {
        Capa::factory()->create(['slug' => 'puntos', 'tipo' => 'punto']);

        $this->getJson('/api/capas/puntos/features?bbox=abc')
            ->assertStatus(422)
            ->assertJsonValidationErrors('bbox');
    }

    public function test_devuelve_404_para_capa_inexistente(): void
    {
        $this->getJson('/api/capas/que-no-existe/features')
            ->assertNotFound();
    }

    public function test_muestra_una_feature_con_su_geometria(): void
    {
        $capa = Capa::factory()->create(['slug' => 'puntos', 'tipo' => 'punto']);
        $feature = Feature::factory()->for($capa)->create([
            'nombre' => 'Morelia',
            'geometry' => $this->puntoEn(-101.2, 19.7),
            'atributos' => ['Clave INEGI' => '16050'],
        ]);

        $respuesta = $this->getJson("/api/features/{$feature->id}");

        $respuesta->assertOk()
            ->assertHeader('Content-Type', 'application/geo+json')
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.nombre', 'Morelia')
            ->assertJsonPath('features.0.properties.atributos.Clave INEGI', '16050')
            ->assertJsonPath('features.0.geometry.coordinates', [-101.2, 19.7]);
    }

    public function test_devuelve_404_para_feature_inexistente(): void
    {
        $this->getJson('/api/features/99999')
            ->assertNotFound();
    }

    public function test_identify_devuelve_las_features_que_contienen_al_punto_ordenadas_por_especificidad(): void
    {
        $capaPuntos = Capa::factory()->create(['slug' => 'cabeceras', 'tipo' => 'punto']);
        $capaPoligonos = Capa::factory()->create(['slug' => 'municipios', 'tipo' => 'poligono']);

        Feature::factory()->for($capaPuntos)->create([
            'nombre' => 'Morelia',
            'geometry' => $this->puntoEn(-101.2, 19.7),
        ]);

        Feature::factory()->for($capaPoligonos)->create([
            'nombre' => 'Municipio de Morelia',
            'geometry' => json_encode([
                'type' => 'Polygon',
                'coordinates' => [[
                    [-101.3, 19.6],
                    [-101.1, 19.6],
                    [-101.1, 19.8],
                    [-101.3, 19.8],
                    [-101.3, 19.6],
                ]],
            ]),
        ]);

        $respuesta = $this->postJson('/api/identify', ['lon' => -101.2, 'lat' => 19.7]);

        $respuesta->assertOk()
            ->assertJsonPath('coordenadas.lon', -101.2)
            ->assertJsonPath('coordenadas.lat', 19.7)
            ->assertJsonCount(2, 'features')
            ->assertJsonPath('features.0.properties.nombre', 'Morelia')
            ->assertJsonPath('features.1.properties.nombre', 'Municipio de Morelia');
    }

    public function test_identify_devuelve_solo_features_de_las_capas_seleccionadas(): void
    {
        $capaSeleccionada = Capa::factory()->create(['slug' => 'cabeceras', 'tipo' => 'punto']);
        $capaNoSeleccionada = Capa::factory()->create(['slug' => 'localidades', 'tipo' => 'punto']);

        Feature::factory()->for($capaSeleccionada)->create([
            'nombre' => 'Morelia',
            'geometry' => $this->puntoEn(-101.2, 19.7),
        ]);
        Feature::factory()->for($capaNoSeleccionada)->create([
            'nombre' => 'Localidad cercana',
            'geometry' => $this->puntoEn(-101.2, 19.7),
        ]);

        $this->postJson('/api/identify', [
            'lon' => -101.2,
            'lat' => 19.7,
            'layers' => ['cabeceras'],
        ])
            ->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.capa', 'cabeceras')
            ->assertJsonPath('features.0.properties.nombre', 'Morelia');
    }

    public function test_identify_no_devuelve_features_si_no_hay_capas_seleccionadas(): void
    {
        $capa = Capa::factory()->create(['slug' => 'cabeceras', 'tipo' => 'punto']);
        Feature::factory()->for($capa)->create([
            'nombre' => 'Morelia',
            'geometry' => $this->puntoEn(-101.2, 19.7),
        ]);

        $this->postJson('/api/identify', [
            'lon' => -101.2,
            'lat' => 19.7,
            'layers' => [],
        ])
            ->assertOk()
            ->assertJsonCount(0, 'features');
    }

    public function test_identify_devuelve_lista_vacia_cuando_el_punto_no_cae_en_nada(): void
    {
        $capa = Capa::factory()->create(['slug' => 'cabeceras', 'tipo' => 'punto']);
        Feature::factory()->for($capa)->create([
            'nombre' => 'Morelia',
            'geometry' => $this->puntoEn(-101.2, 19.7),
        ]);

        $respuesta = $this->postJson('/api/identify', ['lon' => -105.0, 'lat' => 16.0]);

        $respuesta->assertOk()
            ->assertJsonCount(0, 'features');
    }

    public function test_identify_incluye_puntos_cercanos_dentro_de_la_tolerancia_del_zoom(): void
    {
        $capa = Capa::factory()->create(['slug' => 'cabeceras', 'tipo' => 'punto']);
        Feature::factory()->for($capa)->create([
            'nombre' => 'Morelia',
            'geometry' => $this->puntoEn(-101.2, 19.7),
        ]);

        // El clic queda a ~105 m del punto; con zoom 12 la tolerancia
        // (~360 m) lo incluye.
        $respuesta = $this->postJson('/api/identify', ['lon' => -101.199, 'lat' => 19.7, 'zoom' => 12]);

        $respuesta->assertOk()
            ->assertJsonCount(1, 'features')
            ->assertJsonPath('features.0.properties.nombre', 'Morelia');
    }

    public function test_identify_descarta_puntos_fuera_de_la_tolerancia_del_zoom(): void
    {
        $capa = Capa::factory()->create(['slug' => 'cabeceras', 'tipo' => 'punto']);
        Feature::factory()->for($capa)->create([
            'nombre' => 'Morelia',
            'geometry' => $this->puntoEn(-101.2, 19.7),
        ]);

        // El clic queda a ~1 km del punto; con zoom 14 la tolerancia
        // (~90 m) lo excluye.
        $respuesta = $this->postJson('/api/identify', ['lon' => -101.19, 'lat' => 19.7, 'zoom' => 14]);

        $respuesta->assertOk()
            ->assertJsonCount(0, 'features');
    }

    public function test_identify_rechiena_zoom_fuera_de_rango_con_422(): void
    {
        $respuesta = $this->postJson('/api/identify', ['lon' => -101.2, 'lat' => 19.7, 'zoom' => 99]);

        $respuesta->assertStatus(422)
            ->assertJsonValidationErrors('zoom');
    }

    public function test_identify_rechiena_coordenadas_faltantes_con_422(): void
    {
        $respuesta = $this->postJson('/api/identify', []);

        $respuesta->assertStatus(422)
            ->assertJsonValidationErrors(['lon', 'lat']);
    }

    public function test_identify_rechiena_latitud_fuera_de_rango_con_422(): void
    {
        $this->postJson('/api/identify', ['lon' => -101.2, 'lat' => 95.0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('lat');
    }
}
