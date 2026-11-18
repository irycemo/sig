<?php

namespace Tests\Feature\Api;

use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CapaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_listas_las_capas_con_metadatos_y_total_de_features(): void
    {
        $capa = Capa::factory()->create([
            'nombre' => 'Municipios de Michoacán',
            'slug' => 'municipios-michoacan',
            'tipo' => 'poligono',
            'color' => '#0ea5e9',
            'orden' => 2,
        ]);
        Feature::factory()->count(3)->for($capa)->create();

        $respuesta = $this->getJson('/api/capas');

        $respuesta->assertOk()
            ->assertJsonPath('data.0.nombre', 'Municipios de Michoacán')
            ->assertJsonPath('data.0.slug', 'municipios-michoacan')
            ->assertJsonPath('data.0.tipo', 'poligono')
            ->assertJsonPath('data.0.color', '#0ea5e9')
            ->assertJsonPath('data.0.total_features', 3);

        $this->assertStringContainsString('/api/capas/municipios-michoacan/features', $respuesta->json('data.0.features_url'));
    }

    public function test_ordena_las_capas_por_orden_y_despues_por_id(): void
    {
        $segunda = Capa::factory()->create(['nombre' => 'Segunda', 'slug' => 'segunda', 'orden' => 20]);
        $primera = Capa::factory()->create(['nombre' => 'Primera', 'slug' => 'primera', 'orden' => 1]);

        $respuesta = $this->getJson('/api/capas');

        $respuesta->assertOk()
            ->assertJsonPath('data.0.slug', 'primera')
            ->assertJsonPath('data.1.slug', 'segunda');
    }

    public function test_capas_sin_features_devuelve_total_cero(): void
    {
        Capa::factory()->create(['nombre' => 'Vacía', 'slug' => 'vacia', 'tipo' => 'punto']);

        $this->getJson('/api/capas')
            ->assertOk()
            ->assertJsonPath('data.0.total_features', 0);
    }
}
