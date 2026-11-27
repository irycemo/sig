<div class="py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
        @if (session('exito'))
            <div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('exito') }}</div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Administrar capas</h1>
                <p class="mt-1 text-sm text-gray-500">Crea, edita y organiza las capas publicadas en el mapa.</p>
            </div>
            <button wire:click="nuevo" type="button" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Nueva capa</button>
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-sm">
            <div class="border-b border-gray-100 p-4">
                <input wire:model.live.debounce.300ms="buscar" type="search" placeholder="Buscar por nombre o slug…" class="w-full max-w-md rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr><th class="px-5 py-3">Capa</th><th class="px-5 py-3">Tipo</th><th class="px-5 py-3">Features</th><th class="px-5 py-3">Estado</th><th class="px-5 py-3 text-right">Acciones</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($capas as $capa)
                            <tr wire:key="capa-{{ $capa->id }}" class="hover:bg-gray-50">
                                <td class="px-5 py-3"><div class="flex items-center gap-2.5"><span class="h-3 w-3 rounded-full" style="background: {{ $capa->color }}"></span><div><p class="font-medium text-gray-900">{{ $capa->nombre }}</p><p class="font-mono text-xs text-gray-400">/{{ $capa->slug }}</p></div></div></td>
                                <td class="px-5 py-3 text-gray-600">{{ $capa->tipo }}</td>
                                <td class="px-5 py-3 text-gray-600">{{ number_format($capa->features_count) }}</td>
                                <td class="px-5 py-3 text-xs text-gray-500">{{ $capa->visible_por_defecto ? 'Visible' : 'Oculta' }}{{ $capa->carga_por_viewport ? ' · viewport' : '' }}</td>
                                <td class="px-5 py-3"><div class="flex justify-end gap-3"><a href="{{ route('admin.livewire.features', $capa) }}" class="font-medium text-blue-600 hover:text-blue-800">Features</a><button wire:click="editar({{ $capa->id }})" class="font-medium text-gray-600 hover:text-gray-900">Editar</button><button wire:click="eliminar({{ $capa->id }})" wire:confirm="¿Eliminar esta capa y sus features?" class="font-medium text-red-600 hover:text-red-800">Eliminar</button></div></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-gray-500">No hay capas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-gray-100 p-4">{{ $capas->links() }}</div>
        </div>
    </div>

    @if ($mostrarFormulario)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/40 px-4 py-10" wire:keydown.escape="cancelar">
            <div class="mx-auto max-w-2xl rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-5 flex items-center justify-between"><h2 class="text-lg font-semibold text-gray-900">{{ $capaId ? 'Editar capa' : 'Nueva capa' }}</h2><button wire:click="cancelar" class="text-2xl text-gray-400">&times;</button></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="text-sm font-medium text-gray-700">Nombre</label><input wire:model="nombre" class="mt-1 w-full rounded-lg border-gray-300 text-sm">@error('nombre')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="text-sm font-medium text-gray-700">Tipo</label><select wire:model="tipo" class="mt-1 w-full rounded-lg border-gray-300 text-sm"><option value="punto">Punto</option><option value="linea">Línea</option><option value="poligono">Polígono</option></select></div>
                    <div><label class="text-sm font-medium text-gray-700">Color</label><input wire:model="color" type="color" class="mt-1 h-9 w-16 rounded border-gray-300"></div>
                    <div><label class="text-sm font-medium text-gray-700">Orden</label><input wire:model="orden" type="number" min="0" class="mt-1 w-full rounded-lg border-gray-300 text-sm">@error('orden')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="text-sm font-medium text-gray-700">Zoom mínimo</label><input wire:model="zoomMinimo" type="number" min="0" max="24" class="mt-1 w-full rounded-lg border-gray-300 text-sm">@error('zoomMinimo')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label class="text-sm font-medium text-gray-700">Fuente</label><input wire:model="fuente" class="mt-1 w-full rounded-lg border-gray-300 text-sm"></div>
                    <div class="sm:col-span-2"><label class="text-sm font-medium text-gray-700">Descripción</label><textarea wire:model="descripcion" rows="3" class="mt-1 w-full rounded-lg border-gray-300 text-sm"></textarea></div>
                    <label class="flex items-center gap-2 text-sm"><input wire:model="visiblePorDefecto" type="checkbox" class="rounded border-gray-300 text-blue-600"> Visible por defecto</label>
                    <label class="flex items-center gap-2 text-sm"><input wire:model="cargaPorViewport" type="checkbox" class="rounded border-gray-300 text-blue-600"> Carga por viewport</label>
                </div>
                <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 pt-4"><button wire:click="cancelar" class="rounded-lg px-4 py-2 text-sm text-gray-600">Cancelar</button><button wire:click="guardar" wire:loading.attr="disabled" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Guardar</button></div>
            </div>
        </div>
    @endif
</div>
