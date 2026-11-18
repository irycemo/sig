<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Editar feature: {{ $feature->nombre }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-lg bg-white p-6 shadow-sm">
                <form method="POST" action="{{ route('admin.features.update', $feature) }}">
                    @csrf
                    @method('PUT')
                    @include('admin.features._form')

                    <div class="mt-6 flex items-center justify-end gap-3 border-t border-gray-100 pt-4">
                        <a href="{{ route('admin.capas.show', $capa) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">Cancelar</a>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                            Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @vite(['resources/js/editor-geo.js'])
</x-app-layout>
