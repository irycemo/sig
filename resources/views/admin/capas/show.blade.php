<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="h-3.5 w-3.5 rounded-full" style="background: {{ $capa->color }}"></span>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $capa->nombre }}</h2>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.features.create', $capa) }}" class="rounded-md bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700">
                    Nueva feature
                </a>
                <a href="{{ route('admin.capas.edit', $capa) }}" class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Editar capa
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash')

            {{-- Metadatos --}}
            <div class="grid gap-4 rounded-lg bg-white p-5 text-sm shadow-sm md:grid-cols-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Tipo</p>
                    <p class="mt-0.5 font-medium text-gray-800">{{ $capa->tipo }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Slug</p>
                    <p class="mt-0.5 font-mono text-xs text-gray-600">/{{ $capa->slug }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">Fuente</p>
                    <p class="mt-0.5 font-medium text-gray-800">{{ $capa->fuente ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">API</p>
                    <p class="mt-0.5 break-all font-mono text-xs text-gray-600">/api/capas/{{ $capa->slug }}/features</p>
                </div>
                @if ($capa->descripcion)
                    <div class="md:col-span-4 border-t border-gray-100 pt-3">
                        <p class="text-gray-600">{{ $capa->descripcion }}</p>
                    </div>
                @endif
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-3">
                {{-- Tabla de features --}}
                <div class="lg:col-span-2">
                    <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3">
                            <h3 class="text-sm font-semibold text-gray-700">Features ({{ $features->total() }})</h3>
                        </div>
                        <table class="min-w-full divide-y divide-gray-100 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-5 py-2.5">#</th>
                                    <th class="px-5 py-2.5">Nombre</th>
                                    <th class="px-5 py-2.5">Actualizada</th>
                                    <th class="px-5 py-2.5 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($features as $feature)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-5 py-2.5 text-gray-400">{{ $feature->id }}</td>
                                        <td class="px-5 py-2.5 font-medium text-gray-800">{{ $feature->nombre }}</td>
                                        <td class="px-5 py-2.5 text-gray-500">
                                            {{ \Carbon\Carbon::parse($feature->updated_at)->translatedFormat('d M Y H:i') }}
                                        </td>
                                        <td class="px-5 py-2.5">
                                            <div class="flex items-center justify-end gap-3">
                                                <a href="{{ route('admin.features.edit', $feature) }}" class="font-medium text-blue-600 hover:text-blue-800">Editar</a>
                                                <form method="POST" action="{{ route('admin.features.destroy', $feature) }}"
                                                      onsubmit="return confirm('¿Eliminar esta feature?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="font-medium text-red-600 hover:text-red-800">Eliminar</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-5 py-8 text-center text-sm text-gray-500">
                                            Esta capa aún no tiene features.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        @if ($features->hasPages())
                            <div class="border-t border-gray-100 px-5 py-3">
                                {{ $features->links() }}
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Importar / Exportar --}}
                <div class="space-y-4">
                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-semibold text-gray-700">Exportar</h3>
                        <p class="mt-1 text-xs text-gray-500">Descarga la capa completa como GeoJSON.</p>
                        <a href="{{ route('admin.features.exportar', $capa) }}"
                           class="mt-3 inline-flex items-center gap-2 rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M12 3v12m0 0 4-4m-4 4-4-4M4 21h16"/></svg>
                            Descargar GeoJSON
                        </a>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <h3 class="text-sm font-semibold text-gray-700">Importar GeoJSON</h3>
                        <p class="mt-1 text-xs text-gray-500">
                            Sube un archivo (FeatureCollection o Feature) o pega su contenido.
                            Las features se agregan a esta capa.
                        </p>
                        <form method="POST" action="{{ route('admin.features.importar', $capa) }}" enctype="multipart/form-data"
                              class="mt-3 space-y-3">
                            @csrf
                            <input type="file" name="archivo" accept=".geojson,.json,.txt,application/geo+json,application/json"
                                   class="block w-full text-xs text-gray-500 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-blue-700 hover:file:bg-blue-100">
                            <textarea name="geojson" rows="4" placeholder='{ "type": "FeatureCollection", ... }'
                                      class="block w-full rounded-lg border-gray-300 text-xs font-mono shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                            @error('archivo')
                                <p class="text-xs text-red-600">{{ $message }}</p>
                            @enderror
                            <button type="submit" class="w-full rounded-md bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                                Importar en «{{ $capa->nombre }}»
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
