<?php

namespace App\Livewire\Admin;

use App\Models\Capa;
use App\Models\Feature;
use Livewire\Component;
use Livewire\WithPagination;

class FeaturesCrud extends Component
{
    use WithPagination;

    public Capa $capa;

    public string $buscar = '';

    public bool $mostrarFormulario = false;

    public ?int $featureId = null;

    public string $nombre = '';

    public string $geometry = '';

    /** @var array<int, array{clave: string, valor: string}> */
    public array $atributos = [0 => ['clave' => '', 'valor' => '']];

    public function mount(Capa $capa): void
    {
        $this->capa = $capa;
        $this->authorize('view', $capa);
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
        $feature = $this->featureDeCapa($id);
        $this->authorize('update', $feature);
        $geojson = Feature::query()->conGeometry()->whereKey($feature->id)->firstOrFail()->geojson;

        $this->featureId = $feature->id;
        $this->nombre = $feature->nombre;
        $this->geometry = (string) $geojson;
        $this->atributos = collect($feature->atributos ?? [])
            ->map(fn (mixed $valor, string|int $clave): array => [
                'clave' => (string) $clave,
                'valor' => is_scalar($valor)
                    ? (string) $valor
                    : (json_encode($valor, JSON_UNESCAPED_UNICODE) ?: ''),
            ])
            ->values()
            ->all();

        if ($this->atributos === []) {
            $this->atributos = [0 => ['clave' => '', 'valor' => '']];
        }

        $this->resetValidation();
        $this->mostrarFormulario = true;
    }

    public function agregarAtributo(): void
    {
        $ids = array_keys($this->atributos);
        $id = $ids === [] ? 0 : max($ids) + 1;

        $this->atributos[$id] = ['clave' => '', 'valor' => ''];
    }

    public function quitarAtributo(int $id): void
    {
        unset($this->atributos[$id]);
    }

    public function cancelar(): void
    {
        $this->mostrarFormulario = false;
        $this->resetFormulario();
    }

    public function guardar(): void
    {
        $datos = $this->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'geometry' => ['required', 'json'],
            'atributos' => ['array'],
            'atributos.*' => ['array:clave,valor'],
            'atributos.*.clave' => ['nullable', 'string', 'max:255'],
            'atributos.*.valor' => ['nullable', 'string', 'max:2000'],
        ]);
        $geometry = json_decode($datos['geometry'], true);

        if (! is_array($geometry) || ! isset($geometry['type'], $geometry['coordinates'])) {
            $this->addError('geometry', 'La geometría debe ser GeoJSON válido con type y coordinates.');

            return;
        }

        $atributos = [];

        foreach ($datos['atributos'] as $atributo) {
            $clave = trim($atributo['clave'] ?? '');

            if ($clave !== '') {
                $atributos[$clave] = $atributo['valor'] ?? '';
            }
        }

        if ($this->featureId === null) {
            $this->authorize('create', Feature::class);
            $feature = new Feature(['capa_id' => $this->capa->id]);
        } else {
            $feature = $this->featureDeCapa($this->featureId);
            $this->authorize('update', $feature);
        }

        $feature->fill([
            'nombre' => $datos['nombre'],
            'geometry' => json_encode($geometry, JSON_UNESCAPED_UNICODE),
            'atributos' => $atributos === [] ? null : $atributos,
        ]);
        $editando = $this->featureId !== null;
        $feature->save();
        $this->cancelar();
        session()->flash('exito', $editando ? 'Feature actualizada.' : 'Feature creada.');
    }

    public function eliminar(int $id): void
    {
        $feature = $this->featureDeCapa($id);
        $this->authorize('delete', $feature);
        $feature->delete();
        session()->flash('exito', 'Feature eliminada.');
    }

    public function render()
    {
        $features = $this->capa->features()
            ->sinGeometria()
            ->when($this->buscar !== '', fn ($query) => $query->where('nombre', 'like', '%'.$this->buscar.'%'))
            ->orderBy('id')
            ->paginate(25);

        return view('livewire.admin.features-crud', compact('features'))
            ->layout('layouts.app');
    }

    private function featureDeCapa(int $id): Feature
    {
        return $this->capa->features()->whereKey($id)->firstOrFail();
    }

    private function resetFormulario(): void
    {
        $this->reset(['featureId', 'nombre', 'geometry', 'atributos']);
        $this->resetValidation();
    }
}
