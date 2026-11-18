<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Capas</h2>
            <a href="{{ route('admin.capas.create') }}" class="rounded-md bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700">
                Nueva capa
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('partials.flash')

            <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <th class="px-5 py-3">Capa</th>
                            <th class="px-5 py-3">Tipo</th>
                            <th class="px-5 py-3">Features</th>
                            <th class="px-5 py-3">Orden</th>
                            <th class="px-5 py-3">Fuente</th>
                            <th class="px-5 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($capas as $capa)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="h-3 w-3 shrink-0 rounded-full" style="background: {{ $capa->color }}"></span>
                                        <div>
                                            <p class="font-medium text-gray-900">{{ $capa->nombre }}</p>
                                            <p class="text-xs text-gray-400">/{{ $capa->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">{{ $capa->tipo }}</span>
                                </td>
                                <td class="px-5 py-3 text-gray-600">{{ $capa->features_count }}</td>
                                <td class="px-5 py-3 text-gray-600">{{ $capa->orden }}</td>
                                <td class="max-w-48 truncate px-5 py-3 text-gray-500">{{ $capa->fuente ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('admin.capas.show', $capa) }}" class="font-medium text-blue-600 hover:text-blue-800">Ver</a>
                                        <a href="{{ route('admin.capas.edit', $capa) }}" class="font-medium text-gray-600 hover:text-gray-900">Editar</a>
                                        <form method="POST" action="{{ route('admin.capas.destroy', $capa) }}"
                                              onsubmit="return confirm('¿Eliminar la capa y todas sus features?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-medium text-red-600 hover:text-red-800">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-sm text-gray-500">
                                    No hay capas todavía.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
