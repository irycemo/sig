<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiagramaTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_diagrama_exige_login(): void
    {
        $this->get('/diagrama')->assertRedirect(route('login'));
    }

    public function test_un_usuario_autenticado_puede_ver_los_diagramas(): void
    {
        $usuario = User::factory()->create();

        $respuesta = $this->actingAs($usuario)
            ->get('/diagrama')
            ->assertOk()
            ->assertSee('Diagrama del código fuente')
            ->assertSee('Arquitectura general')
            ->assertSee('Modelo de datos');

        $this->assertSame(5, substr_count($respuesta->getContent(), 'class="mermaid"'));
    }
}
