<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Diagrama del código fuente</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <p class="text-sm text-gray-500">
                Renderizado desde <code class="rounded bg-gray-100 px-1.5 py-0.5">docs/diagrama-arquitectura.md</code>.
            </p>

            @forelse ($diagramas as $indice => $codigo)
                <section class="rounded-xl bg-white p-6 shadow-sm">
                    <h3 class="mb-4 text-lg font-semibold text-gray-900">
                        {{ $titulos[$indice] ?? 'Diagrama '.($indice + 1) }}
                    </h3>
                    <pre class="mermaid">{{ $codigo }}</pre>
                </section>
            @empty
                <p class="rounded-lg bg-white p-6 text-sm text-gray-500">
                    No se encontraron diagramas en el documento.
                </p>
            @endforelse
        </div>
    </div>

    <script type="module">
        import mermaid from 'https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.esm.min.mjs';

        mermaid.initialize({
            startOnLoad: true,
            theme: 'default',
            securityLevel: 'loose',
        });
    </script>
</x-app-layout>
