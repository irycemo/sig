<?php

namespace Tests\Feature;

use Tests\TestCase;

class MapViewTest extends TestCase
{
    public function test_el_mapa_muestra_el_header_con_logo_nombre_y_acceso_a_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('SIG Michoacán')
            ->assertSee('Ir al mapa de SIG Michoacán')
            ->assertSee('Iniciar sesión')
            ->assertSee(route('login'));
    }
}
