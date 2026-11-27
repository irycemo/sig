<?php

namespace App\Console\Commands\Concerns;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Llamadas comunes a servicios ArcGIS REST (FeatureServer/MapServer).
 */
trait ConsultaArcGis
{
    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function obtenerJson(string $url, array $query = []): array
    {
        $token = $this->option('token') ?: config('services.arcgis.token');

        if ($token) {
            $query['token'] = $token;
        }

        $respuesta = Http::timeout(180)
            ->retry(2, 1000)
            ->withHeaders(['User-Agent' => 'SIG Michoacán (importador)'])
            ->get($url, [...$query, 'f' => 'json']);

        $respuesta->throw();

        $datos = $respuesta->json();

        if (! is_array($datos)) {
            throw new RuntimeException("Respuesta inesperada de {$url} (no es JSON).");
        }

        if (isset($datos['error'])) {
            $mensaje = $datos['error']['message'] ?? 'error desconocido';
            $detalle = $datos['error']['details'][0] ?? null;

            throw new RuntimeException("ArcGIS respondió: {$mensaje}".($detalle ? " ({$detalle})" : ''));
        }

        return $datos;
    }

    /**
     * @param  array<string, mixed>  $pagina
     */
    private function verificarSrid(array $pagina): void
    {
        $wkid = $pagina['spatialReference']['wkid'] ?? null;

        if ($wkid !== null && (int) $wkid !== 4326) {
            throw new RuntimeException(
                "ArcGIS devolvió coordenadas en SRID {$wkid} pese a pedir 4326. "
                .'Exporta la capa a GeoJSON y usa --origen con el archivo.'
            );
        }
    }

    /**
     * Lista de IDs de la capa y nombre del campo identificador.
     *
     * @return array{0: array<int, int>, 1: string}
     */
    private function idsDeLaCapa(string $capaUrl, string $where): array
    {
        $respuesta = $this->obtenerJson($capaUrl.'/query', [
            'where' => $where,
            'returnIdsOnly' => 'true',
        ]);

        $ids = array_values(array_map('intval', $respuesta['objectIds'] ?? []));

        return [$ids, (string) ($respuesta['objectIdFieldName'] ?? 'OBJECTID')];
    }
}
