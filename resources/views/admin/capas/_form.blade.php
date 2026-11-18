@php
    $capa = $capa ?? null;
@endphp

<div class="grid gap-4 md:grid-cols-2">
    <div class="md:col-span-2">
        <label for="nombre" class="block text-sm font-medium text-gray-700">Nombre</label>
        <input type="text" name="nombre" id="nombre" value="{{ old('nombre', $capa?->nombre) }}" required maxlength="120"
               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
        @error('nombre')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="tipo" class="block text-sm font-medium text-gray-700">Tipo de geometría</label>
        <select name="tipo" id="tipo" required
                class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
            <option value="punto" @selected(old('tipo', $capa?->tipo) === 'punto')>Punto</option>
            <option value="linea" @selected(old('tipo', $capa?->tipo) === 'linea')>Línea</option>
            <option value="poligono" @selected(old('tipo', $capa?->tipo) === 'poligono')>Polígono</option>
        </select>
        @error('tipo')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="color" class="block text-sm font-medium text-gray-700">Color</label>
        <div class="mt-1 flex items-center gap-2">
            <input type="color" name="color" id="color" value="{{ old('color', $capa?->color ?? '#2563eb') }}" required
                   class="h-9 w-14 cursor-pointer rounded-lg border border-gray-300">
            <input type="text" name="color_texto" id="color_texto" value="{{ old('color', $capa?->color ?? '#2563eb') }}" readonly
                   class="block w-full rounded-lg border-gray-300 bg-gray-50 text-sm text-gray-500">
        </div>
        @error('color')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="orden" class="block text-sm font-medium text-gray-700">Orden de aparición</label>
        <input type="number" name="orden" id="orden" min="0" max="10000" value="{{ old('orden', $capa?->orden ?? 0) }}"
               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
        @error('orden')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="fuente" class="block text-sm font-medium text-gray-700">Fuente del dato</label>
        <input type="text" name="fuente" id="fuente" value="{{ old('fuente', $capa?->fuente) }}" maxlength="255"
               placeholder="INEGI, SEMARNAT, INE…"
               class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">
        @error('fuente')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="md:col-span-2">
        <label for="descripcion" class="block text-sm font-medium text-gray-700">Descripción</label>
        <textarea name="descripcion" id="descripcion" rows="3" maxlength="2000"
                  class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-sm">{{ old('descripcion', $capa?->descripcion) }}</textarea>
        @error('descripcion')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <label class="inline-flex items-center gap-2 text-sm text-gray-700">
        <input type="checkbox" name="visible_por_defecto" value="1" @checked(old('visible_por_defecto', $capa?->visible_por_defecto ?? true))
               class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
        Visible por defecto en el mapa
    </label>
</div>
