<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Las geometrías se crearon con un SRID incorrecto (p. ej. 6365)
 * aunque sus coordenadas son lon/lat WGS84 (EPSG:4326).
 *
 * ST_Intersects, ST_GeomFromGeoJSON y compañía exigen que ambas
 * geometrías compartan SRID, así que normalizamos la etiqueta a 4326.
 * Las coordenadas no se tocan: solo se corrige el SRID declarado.
 *
 * MySQL/MariaDB solo ofrecen ST_SRID(g) como lector; no existe el
 * setter de dos argumentos ni ST_SetSRID. Por eso el SRID se reasigna
 * reconstruyendo la geometría desde su WKB, que no lleva SRID.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            'UPDATE features SET geometry = ST_GeomFromWKB(ST_AsWKB(geometry), 4326) WHERE ST_SRID(geometry) <> 4326'
        );
    }

    public function down(): void
    {
        // No hay forma fiable de recuperar el SRID original por fila,
        // así que la reversión no hace nada.
    }
};
