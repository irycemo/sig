<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class DiagramaController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const TITULOS = [
        'Arquitectura general',
        'Modelo de datos',
        'Flujo del mapa público',
        'Flujo administrativo Livewire',
        'Flujo de importación',
    ];

    public function index(): View
    {
        $ruta = base_path('docs/diagrama-arquitectura.md');
        $contenido = is_file($ruta) ? (string) file_get_contents($ruta) : '';

        preg_match_all('/```mermaid\s*(.*?)```/s', $contenido, $coincidencias);

        $diagramas = array_values(array_filter(
            array_map('trim', $coincidencias[1] ?? []),
            fn (string $diagrama): bool => $diagrama !== ''
        ));

        return view('diagrama', [
            'diagramas' => $diagramas,
            'titulos' => self::TITULOS,
        ]);
    }
}
