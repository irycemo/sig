<?php

namespace Tests\Feature;

use Tests\TestCase;

class MapViewTest extends TestCase
{
    public function test_el_mapa_expone_las_urls_de_api_generadas_por_laravel(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-api-capas-url="'.route('capas.index').'"', false)
            ->assertSee('data-api-identify-url="'.route('features.identify').'"', false)
            ->assertSee('data-api-search-url="'.route('search.index').'"', false);
    }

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
