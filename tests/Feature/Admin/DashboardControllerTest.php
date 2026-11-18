<?php

namespace Tests\Feature\Admin;

use App\Models\Capa;
use App\Models\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_admin_ve_el_panel_con_las_capas_y_totales(): void
    {
        $admin = User::factory()->admin()->create();
        $capa = Capa::factory()->create(['nombre' => 'Municipios de Michoacán', 'slug' => 'municipios']);
        Feature::factory()->count(2)->for($capa)->create();

        $respuesta = $this->actingAs($admin)->get('/dashboard');

        $respuesta->assertOk()
            ->assertSee('Municipios de Michoacán')
            ->assertSee('2');
    }

    public function test_un_usuario_no_admin_recibe_403(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->get('/dashboard')
            ->assertForbidden();
    }

    public function test_un_invitado_es_redirigido_al_login(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('login'));
    }
}
