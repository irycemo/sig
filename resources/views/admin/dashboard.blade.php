<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Panel de administración
            </h2>
            <a href="{{ route('mapa') }}" class="text-sm font-medium text-blue-600 hover:text-blue-800">
                Ver el mapa público &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            
            @include('partials.flash')

            {{-- Estadísticas --}}
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Capas</p>
                    <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $totalCapas }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Features</p>
                    <p class="mt-1 text-3xl font-semibold text-gray-900">{{ number_format($totalFeatures) }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Última actualización</p>
                    <p class="mt-1 text-lg font-semibold text-gray-900">
                        {{ $ultimaActualizacion ? \Carbon\Carbon::parse($ultimaActualizacion)->translatedFormat('d M Y H:i') : '—' }}
                    </p>
                </div>
            </div>

            {{-- Capas --}}
            <div class="mt-6 rounded-lg bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-100 px-5 py-3">
                    <h3 class="text-sm font-semibold text-gray-700">Capas del sistema</h3>
                    <div class="flex gap-2">
                        <a href="{{ route('admin.livewire.capas') }}" class="text-sm font-medium text-blue-600 hover:text-blue-800">Administrar con Livewire</a>
                        <a href="{{ route('admin.capas.create') }}" class="rounded-md bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700">Nueva capa</a>
                    </div>
                </div>
                <ul class="divide-y divide-gray-100">
                    @forelse ($capas as $capa)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <span class="h-3 w-3 shrink-0 rounded-full" style="background: {{ $capa->color }}"></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-gray-900">{{ $capa->nombre }}</p>
                                <p class="text-xs text-gray-500">{{ $capa->tipo }} · {{ $capa->features_count }} features</p>
                            </div>
                            <a href="{{ route('admin.capas.show', $capa) }}" class="text-xs font-medium text-blue-600 hover:text-blue-800">Ver</a>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-sm text-gray-500">
                            Aún no hay capas. <a href="{{ route('admin.capas.create') }}" class="text-blue-600 hover:text-blue-800">Crea la primera</a>
                            o ejecuta <code class="rounded bg-gray-100 px-1.5 py-0.5 text-xs">php artisan db:seed --class=InegiMichoacanSeeder</code>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>
