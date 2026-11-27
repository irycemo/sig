<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\CapasCrud;
use App\Livewire\Admin\FeaturesCrud;
use App\Models\Capa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LivewireCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_rutas_livewire_exigen_login(): void
    {
        $this->get('/admin/livewire/capas')->assertRedirect(route('login'));

        $capa = Capa::factory()->create();

        $this->get("/admin/livewire/capas/{$capa->slug}/features")
            ->assertRedirect(route('login'));
    }

    public function test_un_usuario_no_admin_no_puede_entrar_al_crud_livewire(): void
    {
        $usuario = User::factory()->create();
        $capa = Capa::factory()->create();

        $this->actingAs($usuario)->get('/admin/livewire/capas')->assertForbidden();
        $this->actingAs($usuario)->get("/admin/livewire/capas/{$capa->slug}/features")->assertForbidden();
    }

    public function test_admin_puede_crear_y_actualizar_una_capa_con_livewire(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(CapasCrud::class)
            ->call('nuevo')
            ->set('nombre', 'Zonas nuevas')
            ->set('tipo', 'poligono')
            ->set('color', '#db2777')
            ->set('orden', 10)
            ->call('guardar')
            ->assertHasNoErrors();

        $capa = Capa::query()->where('slug', 'zonas-nuevas')->firstOrFail();
        $this->assertSame('poligono', $capa->tipo);

        Livewire::actingAs($admin)
            ->test(CapasCrud::class)
            ->call('editar', $capa->id)
            ->set('nombre', 'Zonas actualizadas')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('capas', ['id' => $capa->id, 'nombre' => 'Zonas actualizadas']);
    }

    public function test_admin_puede_crear_actualizar_y_eliminar_una_feature_con_livewire(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = Capa::factory()->create();
        $geometry = json_encode(['type' => 'Point', 'coordinates' => [-101.2, 19.7]]);

        Livewire::actingAs($admin)
            ->test(FeaturesCrud::class, ['capa' => $capa])
            ->call('nuevo')
            ->set('nombre', 'Feature nueva')
            ->set('geometry', $geometry)
            ->set('atributos.0.clave', 'clave')
            ->set('atributos.0.valor', 'A')
            ->call('agregarAtributo')
            ->set('atributos.1.clave', 'temporal')
            ->set('atributos.1.valor', 'Eliminar')
            ->call('quitarAtributo', 1)
            ->call('agregarAtributo')
            ->set('atributos.2.clave', 'segunda')
            ->set('atributos.2.valor', 'B')
            ->call('guardar')
            ->assertHasNoErrors();

        $feature = $capa->features()->where('nombre', 'Feature nueva')->firstOrFail();
        $this->assertSame('A', $feature->atributos['clave']);
        $this->assertSame('B', $feature->atributos['segunda']);
        $this->assertArrayNotHasKey('temporal', $feature->atributos);

        Livewire::actingAs($admin)
            ->test(FeaturesCrud::class, ['capa' => $capa])
            ->call('editar', $feature->id)
            ->set('nombre', 'Feature editada')
            ->call('guardar')
            ->assertHasNoErrors();

        $feature->refresh();
        $this->assertSame('Feature editada', $feature->nombre);
        $this->assertSame(['clave' => 'A', 'segunda' => 'B'], $feature->atributos);

        Livewire::actingAs($admin)
            ->test(FeaturesCrud::class, ['capa' => $capa])
            ->call('eliminar', $feature->id);

        $this->assertDatabaseMissing('features', ['id' => $feature->id]);
    }
}
