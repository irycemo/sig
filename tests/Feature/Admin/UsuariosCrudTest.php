<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\UsuariosCrud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UsuariosCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_ruta_de_administracion_de_usuarios_exige_autenticacion(): void
    {
        $this->get(route('admin.livewire.usuarios'))
            ->assertRedirect(route('login'));
    }

    public function test_un_usuario_no_administrador_no_puede_entrar_a_la_administracion_de_usuarios(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->get(route('admin.livewire.usuarios'))
            ->assertForbidden();
    }

    public function test_la_navegacion_del_administrador_muestra_el_enlace_a_usuarios(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.livewire.usuarios'))
            ->assertOk()
            ->assertSee(route('admin.livewire.usuarios'));
    }

    public function test_un_administrador_puede_crear_y_actualizar_usuarios(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(UsuariosCrud::class)
            ->call('nuevo')
            ->set('nombre', 'Ana Administradora')
            ->set('email', 'ana@example.test')
            ->set('password', 'Contrasena123!')
            ->set('passwordConfirmation', 'Contrasena123!')
            ->set('esAdmin', true)
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSee('ana@example.test');

        $usuario = User::query()->where('email', 'ana@example.test')->firstOrFail();

        $this->assertSame('Ana Administradora', $usuario->name);
        $this->assertTrue($usuario->es_admin);
        $this->assertTrue(Hash::check('Contrasena123!', $usuario->password));

        Livewire::actingAs($admin)
            ->test(UsuariosCrud::class)
            ->call('editar', $usuario->id)
            ->set('nombre', 'Ana Actualizada')
            ->set('password', '')
            ->set('passwordConfirmation', '')
            ->call('guardar')
            ->assertHasNoErrors();

        $usuario->refresh();

        $this->assertSame('Ana Actualizada', $usuario->name);
        $this->assertTrue(Hash::check('Contrasena123!', $usuario->password));
    }

    public function test_no_guarda_un_correo_duplicado(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'ocupado@example.test']);

        Livewire::actingAs($admin)
            ->test(UsuariosCrud::class)
            ->call('nuevo')
            ->set('nombre', 'Nombre')
            ->set('email', 'ocupado@example.test')
            ->set('password', 'Contrasena123!')
            ->set('passwordConfirmation', 'Contrasena123!')
            ->call('guardar')
            ->assertHasErrors(['email' => 'unique']);

        $this->assertDatabaseMissing('users', ['name' => 'Nombre']);
    }

    public function test_un_administrador_puede_eliminar_a_otro_usuario_pero_no_a_si_mismo(): void
    {
        $admin = User::factory()->admin()->create();
        $usuario = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(UsuariosCrud::class)
            ->call('eliminar', $usuario->id);

        $this->assertModelMissing($usuario);

        Livewire::actingAs($admin)
            ->test(UsuariosCrud::class)
            ->call('eliminar', $admin->id)
            ->assertForbidden();

        $this->assertModelExists($admin);
    }

    public function test_un_administrador_no_puede_cambiar_su_propio_rol(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(UsuariosCrud::class)
            ->call('editar', $admin->id)
            ->set('esAdmin', false)
            ->call('guardar')
            ->assertHasErrors('esAdmin');

        $this->assertTrue($admin->fresh()->es_admin);
    }
}
