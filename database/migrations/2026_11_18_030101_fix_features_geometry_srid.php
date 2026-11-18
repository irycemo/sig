<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Las geometrías se crearon con un SRID incorrecto (p. ej. 6365)
 * aunque sus coordenadas son lon/lat WGS84 (EPSG:4326).
 *
 * ST_Intersects, ST_DWithin y compañía exigen que ambas geometrías
 * compartan SRID, así que normalizamos la etiqueta a 4326.
 * Las coordenadas no se tocan: solo se corrige el SRID declarado.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            'UPDATE features SET geometry = ST_SRID(geometry, 4326) WHERE ST_SRID(geometry) <> 4326'
        );
    }

    public function down(): void
    {
        // No hay forma fiable de recuperar el SRID original por fila,
        // así que la reversión no hace nada.
    }
};
