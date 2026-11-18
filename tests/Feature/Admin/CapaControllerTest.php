<?php

namespace Tests\Feature\Admin;

use App\Models\Capa;
use App\Models\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CapaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/admin/capas')
            ->assertRedirect(route('login'));
    }

    public function test_un_usuario_no_admin_recibe_403(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->get('/admin/capas')
            ->assertForbidden();
    }

    public function test_un_admin_puede_ver_la_lista_de_capas(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = Capa::factory()->create(['nombre' => 'Municipios de Michoacán', 'slug' => 'municipios']);
        Feature::factory()->for($capa)->create();

        $this->actingAs($admin)
            ->get('/admin/capas')
            ->assertOk()
            ->assertSee('Municipios de Michoacán');
    }

    public function test_un_admin_puede_crear_una_capa_con_slug_automatico(): void
    {
        $admin = User::factory()->admin()->create();

        $respuesta = $this->actingAs($admin)->post('/admin/capas', [
            'nombre' => 'Ríos de Michoacán',
            'tipo' => 'linea',
            'color' => '#0ea5e9',
            'fuente' => 'INEGI',
            'descripcion' => 'Cuerpos de agua principales.',
            'orden' => 4,
            'visible_por_defecto' => '1',
        ]);

        $capa = Capa::query()->where('nombre', 'Ríos de Michoacán')->first();

        $this->assertNotNull($capa);
        $this->assertSame('rios-de-michoacan', $capa->slug);
        $this->assertSame('linea', $capa->tipo);
        $this->assertSame(4, $capa->orden);

        $respuesta->assertRedirect(route('admin.capas.show', $capa))
            ->assertSessionHas('exito');
    }

    public function test_genera_slugs_unicos_para_nombres_repetidos(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/capas', [
            'nombre' => 'Prueba',
            'tipo' => 'punto',
            'color' => '#2563eb',
        ]);

        $this->actingAs($admin)->post('/admin/capas', [
            'nombre' => 'Prueba',
            'tipo' => 'punto',
            'color' => '#2563eb',
        ]);

        $this->assertSame(
            ['prueba', 'prueba-2'],
            Capa::query()->orderBy('id')->pluck('slug')->all(),
        );
    }

    public function test_rechiena_el_alta_de_capa_con_datos_faltantes(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/capas', [])
            ->assertSessionHasErrors(['nombre', 'tipo', 'color']);

        $this->assertDatabaseCount('capas', 0);
    }

    public function test_rechiena_color_que_no_sea_hexadecimal(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/capas', [
                'nombre' => 'Capa',
                'tipo' => 'punto',
                'color' => 'azul',
            ])
            ->assertSessionHasErrors('color');
    }

    public function test_un_admin_puede_actualizar_una_capa(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = Capa::factory()->create(['nombre' => 'Antiguo', 'slug' => 'antiguo', 'color' => '#000000']);

        $respuesta = $this->actingAs($admin)->put("/admin/capas/{$capa->slug}", [
            'nombre' => 'Nuevo',
            'tipo' => 'poligono',
            'color' => '#ff0000',
            'orden' => 9,
        ]);

        $capa->refresh();

        $this->assertSame('Nuevo', $capa->nombre);
        $this->assertSame('poligono', $capa->tipo);
        $this->assertSame('#ff0000', $capa->color);
        $this->assertSame('nuevo', $capa->slug);

        $respuesta->assertRedirect(route('admin.capas.show', $capa));
    }

    public function test_un_admin_puede_eliminar_una_capa_junto_con_sus_features(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = Capa::factory()->create(['nombre' => 'Por borrar', 'slug' => 'por-borrar']);
        Feature::factory()->count(3)->for($capa)->create();

        $respuesta = $this->actingAs($admin)->delete("/admin/capas/{$capa->slug}");

        $this->assertModelMissing($capa);
        $this->assertDatabaseCount('features', 0);

        $respuesta->assertRedirect(route('admin.capas.index'))
            ->assertSessionHas('exito');
    }
}
