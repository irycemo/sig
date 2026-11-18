@php
    $atributos = old('atributos', $feature?->atributos ?? []);
@endphp

<div class="space-y-6">
    <div>
        <label for="nombre" class="block text-sm font-medium text-gray-700">Nombre</label>
        <input type="text" name="nombre" id="nombre" value="{{ old('nombre', $feature?->nombre) }}" required maxlength="255"
               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
        @error('nombre')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @include('admin.features._editor')

    <div>
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-medium text-gray-700">Atributos</h3>
            <button type="button" id="agregar-atributo" class="text-xs font-medium text-blue-600 hover:text-blue-800">
                + Agregar atributo
            </button>
        </div>
        <div id="atributos" class="mt-2 space-y-2">
            @forelse ($atributos as $clave => $valor)
                <div class="atributo-fila flex items-center gap-2">
                    <input type="text" value="{{ $clave }}" placeholder="Clave"
                           class="fila-clave block w-2/5 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <input type="text" value="{{ is_scalar($valor) ? $valor : json_encode($valor, JSON_UNESCAPED_UNICODE) }}" placeholder="Valor"
                           class="fila-valor block flex-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <button type="button" class="quitar-atributo rounded p-1 text-gray-400 hover:text-red-600" title="Quitar">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
            @empty
                <div class="atributo-fila flex items-center gap-2">
                    <input type="text" placeholder="Clave"
                           class="fila-clave block w-2/5 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <input type="text" placeholder="Valor"
                           class="fila-valor block flex-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <button type="button" class="quitar-atributo rounded p-1 text-gray-400 hover:text-red-600" title="Quitar">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
            @endforelse
        </div>
        @error('atributos')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
        <input type="hidden" name="geometry" id="geometry" value="{{ old('geometry', $geojson ?? '') }}">
    </div>
</div>

<script>
    (function () {
        const contenedor = document.getElementById('atributos');
        const agregar = document.getElementById('agregar-atributo');

        function plantillaFila() {
            const fila = document.createElement('div');
            fila.className = 'atributo-fila flex items-center gap-2';
            fila.innerHTML =
                '<input type="text" placeholder="Clave" class="fila-clave block w-2/5 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">' +
                '<input type="text" placeholder="Valor" class="fila-valor block flex-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">' +
                '<button type="button" class="quitar-atributo rounded p-1 text-gray-400 hover:text-red-600" title="Quitar">' +
                '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M6 6l12 12M18 6L6 18"/></svg></button>';
            fila.querySelector('.quitar-atributo').addEventListener('click', () => fila.remove());
            return fila;
        }

        contenedor.addEventListener('click', (e) => {
            const boton = e.target.closest('.quitar-atributo');
            if (boton) {
                boton.closest('.atributo-fila').remove();
            }
        });

        if (agregar) {
            agregar.addEventListener('click', () => contenedor.appendChild(plantillaFila()));
        }

        const form = document.querySelector('form');
        form.addEventListener('submit', () => {
            contenedor.querySelectorAll('.fila-clave').forEach((inputClave) => {
                const clave = inputClave.value.trim();
                if (clave === '') {
                    return;
                }

                const valor = inputClave.closest('.atributo-fila').querySelector('.fila-valor').value;
                const oculto = document.createElement('input');
                oculto.type = 'hidden';
                oculto.name = 'atributos[' + clave + ']';
                oculto.value = valor;
                form.appendChild(oculto);
            });
        });
    })();
</script>
