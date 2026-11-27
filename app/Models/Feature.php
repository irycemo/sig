<?php

namespace App\Models;

use Database\Factories\FeatureFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

class Feature extends Model
{
    /** @use HasFactory<FeatureFactory> */
    use HasFactory;

    protected $fillable = [
        'capa_id',
        'nombre',
        'geometry',
        'atributos',
    ];

    protected function casts(): array
    {
        return [
            'atributos' => 'array',
        ];
    }

    public function capa(): BelongsTo
    {
        return $this->belongsTo(Capa::class, 'capa_id');
    }

    /**
     * Acepta GeoJSON (string) y lo convierte a una expresión SQL
     * ST_GeomFromGeoJSON para persistirlo en la columna GEOMETRY.
     *
     * Se fuerza el SRID 4326 (WGS84) para que las geometrías guardadas
     * siempre compartan sistema de referencia, requisito de ST_Intersects,
     * ST_Distance, etc.
     *
     * MariaDB recibe el SRID como tercer argumento de ST_GeomFromGeoJSON
     * porque no existe un setter ST_SRID(g, srid).
     */
    public function setGeometryAttribute(mixed $value): void
    {
        if (is_string($value) && str_starts_with(trim($value), '{')) {

            $quoted = DB::connection()->getPdo()->quote($value);

            $this->attributes['geometry'] = new Expression("ST_GeomFromGeoJSON($quoted, 1, 4326)");

            return;

        }

        $this->attributes['geometry'] = $value;
    }

    /**
     * Devuelve la columna de geometría serializada como GeoJSON
     * bajo el atributo `geojson`, sin traer el binario WKB.
     *
     * Se limitan los decimales a 6 (~11 cm), suficiente para el mapa:
     * el GeoJSON por defecto arrastra 15 decimales y engorda la respuesta.
     */
    public function scopeConGeometry(Builder $query): Builder
    {
        return $query->select(
            'features.id',
            'features.capa_id',
            'features.nombre',
            'features.atributos',
            'features.created_at',
            'features.updated_at',
            DB::raw('ST_AsGeoJSON(features.geometry, 6) AS geojson'),
        );
    }

    /**
     * Lista ligera para administracion: no trae la geometria.
     */
    public function scopeSinGeometria(Builder $query): Builder
    {
        return $query->select(
            'features.id',
            'features.capa_id',
            'features.nombre',
            'features.atributos',
            'features.created_at',
            'features.updated_at',
        );
    }
}
