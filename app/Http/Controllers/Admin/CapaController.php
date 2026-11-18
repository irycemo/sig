<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CapaRequest;
use App\Models\Capa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CapaController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Capa::class);

        $capas = Capa::query()
            ->withCount('features')
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        return view('admin.capas.index', ['capas' => $capas]);
    }

    public function create(): View
    {
        $this->authorize('create', Capa::class);

        return view('admin.capas.create');
    }

    public function store(CapaRequest $request): RedirectResponse
    {
        $this->authorize('create', Capa::class);

        $capa = Capa::query()->create([
            ...$request->validated(),
            'slug' => $this->generarSlug((string) $request->validated('nombre'), null),
            'orden' => $request->validated('orden') ?? 0,
            'visible_por_defecto' => (bool) $request->boolean('visible_por_defecto', true),
        ]);

        return redirect()
            ->route('admin.capas.show', $capa)
            ->with('exito', "Capa «{$capa->nombre}» creada.");
    }

    public function show(Capa $capa): View
    {
        $this->authorize('view', $capa);

        $features = $capa->features()
            ->sinGeometria()
            ->orderBy('id')
            ->paginate(50);

        return view('admin.capas.show', [
            'capa' => $capa,
            'features' => $features,
        ]);
    }

    public function edit(Capa $capa): View
    {
        $this->authorize('update', $capa);

        return view('admin.capas.edit', ['capa' => $capa]);
    }

    public function update(CapaRequest $request, Capa $capa): RedirectResponse
    {
        $this->authorize('update', $capa);

        $capa->update([
            ...$request->validated(),
            'slug' => $this->generarSlug((string) $request->validated('nombre'), $capa->id),
            'orden' => $request->validated('orden') ?? $capa->orden,
            'visible_por_defecto' => (bool) $request->boolean('visible_por_defecto', $capa->visible_por_defecto),
        ]);

        return redirect()
            ->route('admin.capas.show', $capa)
            ->with('exito', "Capa «{$capa->nombre}» actualizada.");
    }

    public function destroy(Capa $capa): RedirectResponse
    {
        $this->authorize('delete', $capa);

        $nombre = $capa->nombre;
        $capa->delete();

        return redirect()
            ->route('admin.capas.index')
            ->with('exito', "Capa «{$nombre}» eliminada junto con sus features.");
    }

    /**
     * Genera un slug único a partir del nombre.
     */
    private function generarSlug(string $nombre, ?int $excluirId): string
    {
        $base = Str::slug($nombre) ?: 'capa';
        $slug = $base;
        $sufijo = 2;

        while (
            Capa::query()
                ->where('slug', $slug)
                ->when($excluirId !== null, fn ($query) => $query->whereKeyNot($excluirId))
                ->exists()
        ) {
            $slug = sprintf('%s-%d', $base, $sufijo++);
        }

        return $slug;
    }
}
