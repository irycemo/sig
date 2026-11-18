<div class="space-y-2">
    <div class="flex items-center justify-between">
        <p class="text-xs text-gray-500">
            Dibuja o edita la geometría ({{ $capa->tipo }}). Puedes arrastrar vértices para ajustarla.
        </p>
        <button type="button" id="editor-limpiar" class="text-xs font-medium text-red-600 hover:text-red-800">
            Borrar geometría
        </button>
    </div>
    <div id="editor-map" class="h-96 w-full rounded-lg border border-gray-200"
         data-tipo="{{ $capa->tipo }}"
         data-geojson="{{ $geojson ?? '' }}"></div>
    @error('geometry')
        <p class="text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
