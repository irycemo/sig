<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SIG Michoacán · Sistema de Información Geográfica</title>
    @vite(['resources/css/app.css', 'resources/js/mapa.js'])
</head>
<body
    class="font-sans antialiased"
    data-api-capas-url="{{ route('capas.index') }}"
    data-api-identify-url="{{ route('features.identify') }}"
    data-api-search-url="{{ route('search.index') }}"
>

    <div class="relative h-screen w-screen overflow-hidden">

        <header class="absolute inset-x-0 top-0 z-[1000] grid h-20 grid-cols-3 items-center border-b border-slate-200/80 bg-white/95 px-3 shadow-sm backdrop-blur sm:px-6">

            <a href="{{ route('mapa') }}" class="">
                <img class="h-16" src="{{ asset('storage/img/logo2.png') }}" alt="Logo">
            </a>

            <div class="min-w-0 justify-self-center text-center">
                <h1 class="truncate text-sm font-bold tracking-tight text-slate-900 sm:text-lg">SIG Michoacán</h1>
                <p class="hidden text-xs text-slate-500 md:block">Sistema de Información Geográfica del Estado de Michoacán</p>
            </div>

            <div class="justify-self-end">
                @guest
                    <a href="{{ route('login') }}" class="inline-flex items-center rounded-lg bg-blue-700 px-2.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 sm:px-4 sm:text-sm">
                        Iniciar sesión
                    </a>
                @else
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 sm:px-4 sm:text-sm">
                            Cerrar sesión
                        </button>
                    </form>
                @endguest
            </div>
        </header>

        <!-- Mapa -->
        <div id="map" class="absolute inset-0 z-0 bg-slate-200"></div>

        <!-- Panel izquierdo: capas + buscador -->
        <aside class="absolute left-4 top-24 z-[1000] flex max-h-[calc(100vh-7rem)] w-80 flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 shadow-xl backdrop-blur">
            <!-- Buscador -->
            <div class="px-4 py-3">
                <form id="form-busqueda" autocomplete="off">
                    <div class="relative">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
                            <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                        </svg>
                        <input
                            id="buscador"
                            type="search"
                            placeholder="Buscar municipio, cabecera o feature…"
                            class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-8 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100"
                        >
                    </div>
                </form>
                <div id="resultados-busqueda" class="mt-1 hidden max-h-64 overflow-y-auto rounded-lg border border-slate-100 bg-white py-1 shadow-md"></div>
            </div>

            <!-- Lista de capas -->
            <div class="flex-1 overflow-y-auto px-4 pb-3">
                <h2 class="mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Capas</h2>
                <ul id="lista-capas" class="space-y-0.5">
                    <li id="estado-carga" class="flex items-center gap-2 px-2 py-3 text-sm text-slate-400">
                        <span class="h-3 w-3 animate-spin rounded-full border border-slate-300 border-t-blue-600"></span>
                        Cargando capas…
                    </li>
                </ul>
            </div>

            <footer class="border-t border-slate-100 bg-slate-50/60 px-4 py-2">
                <p class="text-[10px] leading-relaxed text-slate-400">
                    Datos: INEGI (Marco Geoestadístico 2025) · SEMARNAT INFOTECA · OpenStreetMap / CARTO
                </p>
            </footer>
        </aside>

        <!-- Panel de información (identify) -->
        <aside id="panel-info" class="absolute bottom-4 right-4 z-[1000] hidden flex max-h-[calc(100vh-6rem)] w-[24rem] max-w-[calc(100vw-2rem)] flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white/95 shadow-xl backdrop-blur">
            <header class="flex items-start justify-between gap-2 border-b border-slate-100 px-4 py-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Información del punto</h2>
                    <p id="panel-info-coords" class="font-mono text-[11px] text-slate-400">—</p>
                </div>
                <button type="button" id="cierre-panel-info" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" title="Cerrar">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </header>
            <div id="panel-info-cuerpo" class="min-h-0 flex-1 space-y-2 overflow-y-auto px-4 py-3"></div>
        </aside>
    </div>
</body>
</html>
