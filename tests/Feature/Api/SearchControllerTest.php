<?php

namespace Tests\Feature\Api;

use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_encuentra_features_por_nombre_con_sus_coordenadas(): void
    {
        $capa = Capa::factory()->create(['slug' => 'municipios-michoacan', 'tipo' => 'poligono', 'color' => '#0ea5e9']);

        Feature::factory()->for($capa)->create([
            'nombre' => 'Morelia',
            'geometry' => json_encode(['type' => 'Point', 'coordinates' => [-101.2, 19.7]]),
        ]);
        Feature::factory()->for($capa)->create(['nombre' => 'Apatzingán']);

        $respuesta = $this->getJson('/api/search?q=morelia');

        $respuesta->assertOk()
            ->assertJsonPath('q', 'morelia')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Morelia')
            ->assertJsonPath('data.0.capa.slug', 'municipios-michoacan')
            ->assertJsonPath('data.0.capa.nombre', $capa->nombre)
            ->assertJsonPath('data.0.lon', -101.2)
            ->assertJsonPath('data.0.lat', 19.7);
    }

    public function test_devuelve_lista_vacia_sin_coincidencias(): void
    {
        $capa = Capa::factory()->create(['slug' => 'puntos', 'tipo' => 'punto']);
        Feature::factory()->for($capa)->create(['nombre' => 'Morelia']);

        $this->getJson('/api/search?q=zancudo')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_rechiena_busqueda_sin_termino_con_422(): void
    {
        $this->getJson('/api/search')
            ->assertStatus(422)
            ->assertJsonValidationErrors('q');
    }

    public function test_rechiena_termo_de_un_solo_caracter_con_422(): void
    {
        $this->getJson('/api/search?q=a')
            ->assertStatus(422)
            ->assertJsonValidationErrors('q');
    }

    public function test_limita_los_resultados_a_20(): void
    {
        $capa = Capa::factory()->create(['slug' => 'puntos', 'tipo' => 'punto']);
        Feature::factory()
            ->count(25)
            ->for($capa)
            ->sequence(fn (Sequence $sequence): array => ['nombre' => 'Calle Test '.str_pad((string) ($sequence->index + 1), 2, '0', STR_PAD_LEFT)])
            ->create();

        $this->getJson('/api/search?q=calle+test')
            ->assertOk()
            ->assertJsonCount(20, 'data');
    }
}
