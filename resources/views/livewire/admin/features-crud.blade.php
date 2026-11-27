<div class="py-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
        @if (session('exito'))<div class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('exito') }}</div>@endif
        <div class="flex flex-wrap items-center justify-between gap-3"><div><a href="{{ route('admin.livewire.capas') }}" class="text-sm text-blue-600">← Capas</a><h1 class="mt-1 text-2xl font-semibold text-gray-900">Features: {{ $capa->nombre }}</h1><p class="text-sm text-gray-500">{{ number_format($features->total()) }} elementos</p></div><button wire:click="nuevo" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Nueva feature</button></div>
        <div class="overflow-hidden rounded-xl bg-white shadow-sm"><div class="border-b border-gray-100 p-4"><input wire:model.live.debounce.300ms="buscar" placeholder="Buscar por nombre…" class="w-full max-w-md rounded-lg border-gray-300 text-sm"></div><div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-100 text-sm"><thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500"><tr><th class="px-5 py-3">ID</th><th class="px-5 py-3">Nombre</th><th class="px-5 py-3">Atributos</th><th class="px-5 py-3 text-right">Acciones</th></tr></thead><tbody class="divide-y divide-gray-100">@forelse ($features as $feature)<tr wire:key="feature-{{ $feature->id }}"><td class="px-5 py-3 text-gray-400">{{ $feature->id }}</td><td class="px-5 py-3 font-medium text-gray-800">{{ $feature->nombre }}</td><td class="max-w-md truncate px-5 py-3 text-xs text-gray-500">{{ $feature->atributos ? json_encode($feature->atributos, JSON_UNESCAPED_UNICODE) : '—' }}</td><td class="px-5 py-3"><div class="flex justify-end gap-3"><button wire:click="editar({{ $feature->id }})" class="font-medium text-blue-600">Editar</button><button wire:click="eliminar({{ $feature->id }})" wire:confirm="¿Eliminar esta feature?" class="font-medium text-red-600">Eliminar</button></div></td></tr>@empty<tr><td colspan="4" class="px-5 py-10 text-center text-gray-500">No hay features.</td></tr>@endforelse</tbody></table></div><div class="border-t border-gray-100 p-4">{{ $features->links() }}</div></div>
    </div>
    @if ($mostrarFormulario)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/40 px-4 py-10">
            <div class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-xl">
                <div class="mb-5 flex justify-between">
                    <h2 class="text-lg font-semibold">{{ $featureId ? 'Editar feature' : 'Nueva feature' }}</h2>
                    <button wire:click="cancelar" class="text-2xl text-gray-400">&times;</button>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="feature-nombre" class="text-sm font-medium">Nombre</label>
                        <input id="feature-nombre" wire:model="nombre" class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                        @error('nombre')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="feature-geometry" class="text-sm font-medium">Geometría GeoJSON</label>
                        <textarea id="feature-geometry" wire:model="geometry" rows="8" class="mt-1 w-full rounded-lg border-gray-300 font-mono text-xs"></textarea>
                        @error('geometry')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-medium text-gray-700">Atributos</h3>
                            <button type="button" wire:click="agregarAtributo" class="text-xs font-medium text-blue-600 hover:text-blue-800">
                                + Agregar atributo
                            </button>
                        </div>

                        <div class="mt-2 space-y-2">
                            @foreach ($atributos as $indice => $atributo)
                                <div wire:key="atributo-{{ $indice }}">
                                    <div class="flex items-center gap-2">
                                        <input wire:model="atributos.{{ $indice }}.clave" placeholder="Clave" class="block w-2/5 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <input wire:model="atributos.{{ $indice }}.valor" placeholder="Valor" class="block flex-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <button type="button" wire:click="quitarAtributo({{ $indice }})" class="rounded p-1 text-gray-400 hover:text-red-600" title="Quitar atributo" aria-label="Quitar atributo">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M6 6l12 12M18 6L6 18"/></svg>
                                        </button>
                                    </div>
                                    @error("atributos.{$indice}.clave")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                    @error("atributos.{$indice}.valor")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        </div>

                        @error('atributos')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3 border-t border-gray-100 pt-4">
                    <button wire:click="cancelar" class="rounded-lg px-4 py-2 text-sm text-gray-600">Cancelar</button>
                    <button wire:click="guardar" wire:loading.attr="disabled" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">Guardar</button>
                </div>
            </div>
        </div>
    @endif
</div>
