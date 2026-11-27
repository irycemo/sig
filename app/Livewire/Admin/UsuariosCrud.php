<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithPagination;

class UsuariosCrud extends Component
{
    use WithPagination;

    public string $buscar = '';

    public bool $mostrarFormulario = false;

    public ?int $usuarioId = null;

    public string $nombre = '';

    public string $email = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public bool $esAdmin = false;

    public function mount(): void
    {
        $this->authorize('viewAny', User::class);
    }

    public function updatingBuscar(): void
    {
        $this->resetPage();
    }

    public function nuevo(): void
    {
        $this->authorize('create', User::class);
        $this->resetFormulario();
        $this->mostrarFormulario = true;
    }

    public function editar(int $id): void
    {
        $usuario = User::query()->findOrFail($id);
        $this->authorize('update', $usuario);

        $this->usuarioId = $usuario->id;
        $this->nombre = $usuario->name;
        $this->email = $usuario->email;
        $this->esAdmin = $usuario->es_admin;
        $this->resetValidation();
        $this->mostrarFormulario = true;
    }

    public function cancelar(): void
    {
        $this->mostrarFormulario = false;
        $this->resetFormulario();
    }

    public function guardar(): void
    {
        $usuario = $this->usuarioId === null
            ? null
            : User::query()->findOrFail($this->usuarioId);

        if ($usuario === null) {
            $this->authorize('create', User::class);
        } else {
            $this->authorize('update', $usuario);
        }

        $datos = $this->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($usuario),
            ],
            'password' => [
                $usuario === null ? 'required' : 'nullable',
                Password::defaults(),
            ],
            'passwordConfirmation' => ['required_with:password', 'same:password'],
            'esAdmin' => ['required', 'boolean'],
        ]);

        if ($usuario?->is(auth()->user()) && $usuario->es_admin !== $datos['esAdmin']) {
            $this->addError('esAdmin', 'No puedes cambiar tu propio rol de administrador.');

            return;
        }

        $guardado = DB::transaction(function () use ($datos, $usuario): bool {
            if ($usuario?->es_admin && ! $datos['esAdmin']) {
                $administradores = $this->administradoresBloqueados()->get(['id']);

                if ($administradores->count() <= 1) {
                    return false;
                }
            }

            $usuario ??= new User;
            $usuario->fill([
                'name' => $datos['nombre'],
                'email' => $datos['email'],
                'es_admin' => $datos['esAdmin'],
            ]);

            if ($datos['password'] !== null && $datos['password'] !== '') {
                $usuario->password = $datos['password'];
            }

            $usuario->save();

            return true;
        });

        if (! $guardado) {
            $this->addError('esAdmin', 'Debe permanecer al menos un administrador.');

            return;
        }

        $editando = $this->usuarioId !== null;
        $this->cancelar();
        session()->flash('exito', $editando ? 'Usuario actualizado.' : 'Usuario creado.');
    }

    public function eliminar(int $id): void
    {
        $usuario = User::query()->findOrFail($id);
        $this->authorize('delete', $usuario);

        $eliminado = DB::transaction(function () use ($usuario): bool {
            if ($usuario->es_admin) {
                $administradores = $this->administradoresBloqueados()->get(['id']);

                if ($administradores->count() <= 1) {
                    return false;
                }
            }

            $usuario->delete();

            return true;
        });

        if (! $eliminado) {
            $this->addError('usuarios', 'No puedes eliminar al último administrador.');

            return;
        }

        session()->flash('exito', 'Usuario eliminado.');
    }

    public function render()
    {
        $usuarios = User::query()
            ->select(['id', 'name', 'email', 'es_admin', 'created_at'])
            ->when($this->buscar !== '', fn (Builder $query) => $query->where(function (Builder $query): void {
                $query->where('name', 'like', '%'.$this->buscar.'%')
                    ->orWhere('email', 'like', '%'.$this->buscar.'%');
            }))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(15);

        return view('livewire.admin.usuarios-crud', compact('usuarios'))
            ->layout('layouts.app');
    }

    private function administradoresBloqueados(): Builder
    {
        return User::query()
            ->where('es_admin', true)
            ->lockForUpdate();
    }

    private function resetFormulario(): void
    {
        $this->reset([
            'usuarioId', 'nombre', 'email', 'password', 'passwordConfirmation', 'esAdmin',
        ]);
        $this->resetValidation();
    }
}
