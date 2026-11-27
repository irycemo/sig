<?php

namespace App\Livewire\Admin;

use App\Models\Capa;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class CapasCrud extends Component
{
    use WithPagination;

    public string $buscar = '';

    public bool $mostrarFormulario = false;

    public ?int $capaId = null;

    public string $nombre = '';

    public string $tipo = 'punto';

    public string $color = '#2563eb';

    public string $fuente = '';

    public string $descripcion = '';

    public int $orden = 0;

    public bool $visiblePorDefecto = true;

    public bool $cargaPorViewport = false;

    public int $zoomMinimo = 0;

    public function mount(): void
    {
        $this->authorize('viewAny', Capa::class);
    }

    public function updatingBuscar(): void
    {
        $this->resetPage();
    }

    public function nuevo(): void
    {
        $this->resetFormulario();
        $this->mostrarFormulario = true;
    }

    public function editar(int $id): void
    {
        $capa = Capa::query()->findOrFail($id);
        $this->authorize('update', $capa);

        $this->capaId = $capa->id;
        $this->nombre = $capa->nombre;
        $this->tipo = $capa->tipo;
        $this->color = $capa->color;
        $this->fuente = (string) $capa->fuente;
        $this->descripcion = (string) $capa->descripcion;
        $this->orden = $capa->orden;
        $this->visiblePorDefecto = $capa->visible_por_defecto;
        $this->cargaPorViewport = $capa->carga_por_viewport;
        $this->zoomMinimo = $capa->zoom_minimo;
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
        $datos = $this->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', 'in:punto,linea,poligono'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'fuente' => ['nullable', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'orden' => ['integer', 'min:0', 'max:10000'],
            'zoomMinimo' => ['integer', 'min:0', 'max:24'],
        ]);

        if ($this->capaId === null) {
            $this->authorize('create', Capa::class);
            $capa = new Capa;
        } else {
            $capa = Capa::query()->findOrFail($this->capaId);
            $this->authorize('update', $capa);
        }

        $capa->fill([
            'nombre' => $datos['nombre'],
            'slug' => $this->slugUnico($datos['nombre'], $capa->id),
            'tipo' => $datos['tipo'],
            'color' => $datos['color'],
            'fuente' => $datos['fuente'] ?: null,
            'descripcion' => $datos['descripcion'] ?: null,
            'orden' => $datos['orden'],
            'visible_por_defecto' => $this->visiblePorDefecto,
            'carga_por_viewport' => $this->cargaPorViewport,
            'zoom_minimo' => $datos['zoomMinimo'],
        ]);
        $editando = $this->capaId !== null;
        $capa->save();
        $this->cancelar();
        session()->flash('exito', $editando ? 'Capa actualizada.' : 'Capa creada.');
    }

    public function eliminar(int $id): void
    {
        $capa = Capa::query()->findOrFail($id);
        $this->authorize('delete', $capa);
        $nombre = $capa->nombre;
        $capa->delete();
        session()->flash('exito', "Capa «{$nombre}» eliminada.");
    }

    public function render()
    {
        $capas = Capa::query()
            ->withCount('features')
            ->when($this->buscar !== '', fn ($query) => $query->where(function ($query): void {
                $query->where('nombre', 'like', '%'.$this->buscar.'%')
                    ->orWhere('slug', 'like', '%'.$this->buscar.'%');
            }))
            ->orderBy('orden')
            ->orderBy('id')
            ->paginate(15);

        return view('livewire.admin.capas-crud', compact('capas'))
            ->layout('layouts.app');
    }

    private function resetFormulario(): void
    {
        $this->reset([
            'capaId', 'nombre', 'fuente', 'descripcion', 'orden',
        ]);
        $this->tipo = 'punto';
        $this->color = '#2563eb';
        $this->visiblePorDefecto = true;
        $this->cargaPorViewport = false;
        $this->zoomMinimo = 0;
        $this->resetValidation();
    }

    private function slugUnico(string $nombre, ?int $excluirId): string
    {
        $base = Str::slug($nombre) ?: 'capa';
        $slug = $base;
        $sufijo = 2;

        while (Capa::query()->where('slug', $slug)->when($excluirId, fn ($query) => $query->whereKeyNot($excluirId))->exists()) {
            $slug = $base.'-'.$sufijo++;
        }

        return $slug;
    }
}
