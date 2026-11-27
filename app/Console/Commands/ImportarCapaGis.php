<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ConsultaArcGis;
use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Migra una capa desde ArcGIS REST (FeatureServer/MapServer) o desde un
 * GeoJSON ya exportado hacia el modelo Capa/Feature de este SIG.
 *
 * Los elementos se guardan siempre en WGS84 (SRID 4326): si el servicio
 * está en otra referencia se pide outSR=4326 a ArcGIS y se verifica la
 * respuesta antes de escribir.
 */
class ImportarCapaGis extends Command
{
    use ConsultaArcGis;

    /**
     * Campos que se intentan usar como nombre cuando el servicio no
     * declara displayField.
     */
    private const CAMPOS_NOMBRE = [
        'nombre', 'name', 'Nombre', 'NOMBRE', 'NAME',
        'nom_agem', 'nom_loc', 'nom_agee', 'NOM_CAB', 'NOM_MUN', 'NOM_ENT',
    ];

    /** IDs que se piden por consulta al servicio (límite del IN). */
    private const ELEMENTOS_POR_CONSULTA = 400;

    /** Filas por INSERT masivo. */
    private const FILAS_POR_INSERT = 500;

    protected $signature = 'gis:importar
        {origen : URL de un FeatureServer/MapServer o ruta a un .geojson/.json}
        {--capa-index= : ID de capa cuando la URL es la raíz del servicio}
        {--nombre= : Nombre de la capa en el SIG (por defecto el del servicio)}
        {--capa= : Slug destino (se genera a partir del nombre)}
        {--tipo= : punto|linea|poligono (por defecto se detecta)}
        {--color= : Color hexadecimal de la capa}
        {--fuente= : Procedencia de los datos}
        {--descripcion= : Descripción de la capa}
        {--orden= : Orden en el panel de capas (por defecto, al final)}
        {--visible=1 : 1 para mostrarla al abrir el mapa, 0 para dejarla oculta}
        {--viewport : Carga la capa por viewport en el mapa (para capas pesadas)}
        {--zoom-minimo=0 : Zoom de Leaflet a partir del cual se pide la capa}
        {--campo-nombre= : Campos candidatos para el nombre, separados por coma}
        {--prefijo-nombre= : Texto que se antepone al nombre de cada elemento}
        {--atributos=ninguno : todos | ninguno | lista de campos separados por coma}
        {--token= : Token para servicios protegidos (por defecto ARCGIS_TOKEN)}
        {--where= : Filtro ArcGIS para limitar los elementos (por defecto 1=1, sólo REST)}
        {--limite= : Máximo de elementos a importar}
        {--reemplazar : Borra los elementos existentes de la capa destino}
        {--inspeccionar : Muestra la estructura del origen sin escribir nada}';

    protected $description = 'Importa una capa desde ArcGIS REST o un GeoJSON al SIG';

    public function handle(): int
    {
        $origen = (string) $this->argument('origen');

        try {
            if ($this->esUrl($origen)) {
                $this->importarDesdeServicio($origen);
            } else {
                $this->importarDesdeArchivo($origen);
            }
        } catch (RuntimeException $excepcion) {
            $this->error($excepcion->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function esUrl(string $origen): bool
    {
        return str_starts_with($origen, 'http://') || str_starts_with($origen, 'https://');
    }

    private function where(): string
    {
        $where = trim((string) $this->option('where'));

        return $where !== '' ? $where : '1=1';
    }

    private function importarDesdeServicio(string $url): void
    {
        [$servicio, $capaIndex] = $this->resolverServicio($url);

        if ($capaIndex === null) {
            $this->listarCapasDelServicio($servicio);

            return;
        }

        $capaUrl = $servicio.'/'.$capaIndex;
        $meta = $this->obtenerJson($capaUrl);

        if (! str_contains((string) ($meta['capabilities'] ?? 'Query'), 'Query')) {
            throw new RuntimeException('La capa del servicio no permite consultas (capabilities: '.($meta['capabilities'] ?? 'desconocidas').').');
        }

        if ($this->option('inspeccionar')) {
            $this->inspeccionarServicio($capaUrl, $meta);

            return;
        }

        $geometryType = (string) ($meta['geometryType'] ?? '');
        $displayField = isset($meta['displayField']) ? (string) $meta['displayField'] : null;
        $nombrePorDefecto = (string) ($meta['name'] ?? "Capa {$capaIndex}");
        $descripcion = trim((string) ($meta['description'] ?? '')) ?: null;
        $fuente = 'ArcGIS · '.(parse_url($servicio, PHP_URL_HOST) ?: $servicio);

        $nombre = (string) ($this->option('nombre') ?: $nombrePorDefecto);
        $slug = Str::slug((string) ($this->option('capa') ?: $nombre)) ?: 'capa';
        $tipo = $this->tipoAVisual((string) ($this->option('tipo') ?: $this->tipoDesdeEsri($geometryType)));

        $capa = $this->prepararCapa($slug, $this->datosCapa($nombre, $tipo, $descripcion, $fuente));

        $candidatos = $this->candidatosNombre($displayField);
        $campoNombre = $this->primerCampoDisponible(
            array_map(fn (array $campo): string => (string) ($campo['name'] ?? ''), $meta['fields'] ?? []),
            $candidatos
        );

        [$objectIds, $campoOid] = $this->idsDeLaCapa($capaUrl, $this->where());

        if ($objectIds === []) {
            $elementos = $this->descargarSinIds($capaUrl, $this->where(), $this->limite(), $meta);

            $this->insertarElementos($capa, $elementos, true, $geometryType, $candidatos, $campoNombre);

            return;
        }

        if ($this->limite() !== null) {
            $objectIds = array_slice($objectIds, 0, $this->limite());
        }

        $this->insertarPorLotes($capa, $capaUrl, $objectIds, $campoOid, $geometryType, $candidatos, $campoNombre);
    }

    private function limite(): ?int
    {
        return $this->option('limite') !== null ? (int) $this->option('limite') : null;
    }

    private function importarDesdeArchivo(string $ruta): void
    {
        if (preg_match('/\.(gdb|shp|dbf|kml|kmz|zip)$/i', $ruta)) {
            throw new RuntimeException(
                'Ese formato no se puede leer directamente. Exporta la capa a GeoJSON desde ArcGIS Pro '
                .'(Export Features → GeoJSON) o con `ogr2ogr -f GeoJSON salida.geojson origen.gdb capa`.'
            );
        }

        if (! is_file($ruta)) {
            throw new RuntimeException("No existe el archivo: {$ruta}");
        }

        $contenido = (string) file_get_contents($ruta);
        $decodificado = json_decode($contenido, true);

        if (! is_array($decodificado) || ! isset($decodificado['type'])) {
            throw new RuntimeException('El archivo no es un GeoJSON válido (falta "type").');
        }

        $elementos = match ($decodificado['type']) {
            'FeatureCollection' => $decodificado['features'] ?? [],
            'Feature' => [$decodificado],
            default => throw new RuntimeException('El GeoJSON debe ser un FeatureCollection o un Feature.'),
        };

        if (! is_array($elementos) || $elementos === []) {
            throw new RuntimeException('El GeoJSON no contiene elementos.');
        }

        if ($this->option('inspeccionar')) {
            $this->inspeccionarArchivo($ruta, $elementos);

            return;
        }

        $this->importarElementos(
            elementos: $elementos,
            esri: false,
            nombrePorDefecto: pathinfo($ruta, PATHINFO_FILENAME),
            geometryType: null,
            descripcionPorDefecto: null,
            fuentePorDefecto: 'GeoJSON · '.basename($ruta),
        );
    }

    /**
     * @return array{0: string, 1: int|null}
     */
    private function resolverServicio(string $url): array
    {
        $url = rtrim($url, '/');

        if (str_ends_with($url, '/query')) {
            $url = substr($url, 0, -strlen('/query'));
        }

        if (! preg_match('#^(.*/(?:FeatureServer|MapServer))(?:/(\d+))?$#i', $url, $partes)) {
            throw new RuntimeException('La URL no parece un servicio ArcGIS REST (debe contener /FeatureServer o /MapServer).');
        }

        $indice = $partes[2] ?? $this->option('capa-index');

        return [$partes[1], $indice !== null ? (int) $indice : null];
    }

    private function listarCapasDelServicio(string $servicio): void
    {
        $meta = $this->obtenerJson($servicio);
        $capas = $meta['layers'] ?? [];

        if ($capas === []) {
            throw new RuntimeException("El servicio {$servicio} no reporta capas; agrega el ID de la capa a la URL.");
        }

        $this->info("Servicio: {$servicio}");

        $this->table(
            ['ID', 'Nombre', 'Geometría', 'Tipo en el SIG'],
            array_map(fn (array $capa): array => [
                $capa['id'] ?? '?',
                $capa['name'] ?? '—',
                $capa['geometryType'] ?? '—',
                $this->tipoDesdeEsri($capa['geometryType'] ?? null) ?? '—',
            ], $capas)
        );

        $this->line('Vuelve a ejecutar el comando con --capa-index=<ID>.');
    }

    private function inspeccionarServicio(string $capaUrl, array $meta): void
    {
        try {
            $conteo = $this->obtenerJson($capaUrl.'/query', [
                'where' => $this->where(),
                'returnCountOnly' => 'true',
            ]);
            $total = isset($conteo['count']) ? (int) $conteo['count'] : null;
        } catch (RuntimeException) {
            $total = null;
        }

        $this->info('Capa: '.($meta['name'] ?? $capaUrl));
        $this->line('  Tipo de geometría: '.($meta['geometryType'] ?? '—').' → '.($this->tipoDesdeEsri($meta['geometryType'] ?? null) ?? '—'));
        $this->line('  Elementos: '.($total ?? 'desconocido'));

        $campos = $meta['fields'] ?? [];
        $nombresDisponibles = array_map(fn (array $campo): string => (string) ($campo['name'] ?? ''), $campos);
        $campoNombre = $this->primerCampoDisponible($nombresDisponibles, $this->candidatosNombre($meta['displayField'] ?? null));

        $this->line('  Campo de nombre sugerido: '.($campoNombre ?? 'ninguno'));
        $this->line('  displayField del servicio: '.($meta['displayField'] ?? '—'));
        $this->line('  Campo identificador (OID): '.($meta['objectIdField'] ?? '—'));
        $this->line('  Descripción: '.(trim((string) ($meta['description'] ?? '')) ?: '—'));

        if ($campos !== []) {
            $this->table(
                ['Campo', 'Alias', 'Tipo'],
                array_map(fn (array $campo): array => [
                    $campo['name'] ?? '',
                    $campo['alias'] ?? '',
                    $campo['type'] ?? '',
                ], $campos)
            );
        }

        $this->line('Modo --inspeccionar: no se escribió nada.');
    }

    private function inspeccionarArchivo(string $ruta, array $elementos): void
    {
        $tipos = [];
        $campos = [];

        foreach ($elementos as $elemento) {
            $tipo = $elemento['geometry']['type'] ?? null;

            if (is_string($tipo)) {
                $tipos[$tipo] = true;
            }

            foreach (array_keys(is_array($elemento['properties'] ?? null) ? $elemento['properties'] : []) as $campo) {
                $campos[$campo] = true;
            }
        }

        $this->info("Archivo: {$ruta}");
        $this->line('  Elementos: '.count($elementos));
        $this->line('  Geometrías: '.(implode(', ', array_keys($tipos)) ?: '—'));
        $this->line('  Campos: '.(implode(', ', array_keys($campos)) ?: '—'));
        $this->line('Modo --inspeccionar: no se escribió nada.');
    }

    /**
     * Importa los elementos de una capa que no soporta returnIdsOnly.
     *
     * @param  array<string, mixed>  $meta
     * @return array<int, array<string, mixed>>
     */
    private function descargarSinIds(string $capaUrl, string $where, ?int $limite, array $meta): array
    {
        $pagina = $this->obtenerJson($capaUrl.'/query', [
            'where' => $where,
            'outFields' => '*',
            'returnGeometry' => 'true',
            'outSR' => '4326',
            'resultRecordCount' => (string) ($limite ?? $meta['maxRecordCount'] ?? 1000),
        ]);

        $this->verificarSrid($pagina);

        if (($pagina['exceededTransferLimit'] ?? false) === true) {
            throw new RuntimeException(
                'El servicio no soporta returnIdsOnly y la respuesta quedó truncada. '
                .'Limita con --where o --limite, o exporta la capa a GeoJSON.'
            );
        }

        $elementos = $pagina['features'] ?? [];

        return $limite !== null ? array_slice($elementos, 0, $limite) : $elementos;
    }

    /**
     * Descarga e inserta la capa lote por lote. A diferencia de una descarga
     * completa, esto permite importar capas de cientos de miles de elementos
     * sin agotar la memoria del proceso.
     *
     * @param  array<int, int>  $objectIds
     * @param  array<int, string>  $candidatos
     */
    private function insertarPorLotes(
        Capa $capa,
        string $capaUrl,
        array $objectIds,
        string $campoOid,
        ?string $geometryType,
        array $candidatos,
        ?string $campoNombre,
    ): void {
        $total = 0;
        $descartados = 0;

        $this->output->progressStart(count(array_chunk($objectIds, self::ELEMENTOS_POR_CONSULTA)));

        foreach (array_chunk($objectIds, self::ELEMENTOS_POR_CONSULTA) as $lote) {
            $pagina = $this->obtenerJson($capaUrl.'/query', [
                'where' => $campoOid.' IN ('.implode(',', $lote).')',
                'outFields' => '*',
                'returnGeometry' => 'true',
                'outSR' => '4326',
            ]);

            $this->verificarSrid($pagina);

            $elementos = $pagina['features'] ?? [];
            $normalizados = $this->normalizarElementos($elementos, true, $geometryType, $candidatos, $campoNombre);

            if ($normalizados !== []) {
                DB::transaction(fn () => $this->insertarLote($capa, $normalizados));
            }

            $total += count($normalizados);
            $descartados += count($elementos) - count($normalizados);

            $this->output->progressAdvance();
        }

        $this->output->progressFinish();

        $this->reportarImportacion($capa, $total, $descartados);
    }

    /**
     * Crea o reemplaza la capa destino y deja lista su estructura.
     *
     * @param  array<string, mixed>  $datosCapa
     */
    private function prepararCapa(string $slug, array $datosCapa): Capa
    {
        $capa = Capa::query()->where('slug', $slug)->first();

        if ($capa !== null && ! $this->option('reemplazar')) {
            throw new RuntimeException(
                "Ya existe una capa con slug «{$slug}». Usa --reemplazar para reimportarla o --capa=otro-slug."
            );
        }

        if ($capa === null) {
            return Capa::query()->create([...$datosCapa, 'slug' => $slug]);
        }

        $capa->features()->delete();
        $capa->fill($datosCapa)->save();

        return $capa;
    }

    /**
     * @return array<string, mixed>
     */
    private function datosCapa(string $nombre, string $tipo, ?string $descripcionPorDefecto, string $fuentePorDefecto): array
    {
        $orden = $this->option('orden') !== null
            ? (int) $this->option('orden')
            : ((int) Capa::query()->max('orden')) + 1;

        $color = (string) ($this->option('color') ?: '#2563eb');

        if (! preg_match('/^#[0-9a-f]{6}$/i', $color)) {
            throw new RuntimeException("El color «{$color}» no es hexadecimal (#rrggbb).");
        }

        return [
            'nombre' => $nombre,
            'tipo' => $tipo,
            'color' => $color,
            'fuente' => $this->option('fuente') ?: $fuentePorDefecto,
            'descripcion' => $this->option('descripcion') ?: $descripcionPorDefecto,
            'orden' => $orden,
            'visible_por_defecto' => (bool) ((int) $this->option('visible')),
            'carga_por_viewport' => (bool) $this->option('viewport'),
            'zoom_minimo' => (int) ($this->option('zoom-minimo') ?? 0),
        ];
    }

    private function reportarImportacion(Capa $capa, int $total, int $descartados): void
    {
        $this->info("Capa «{$capa->nombre}» ({$capa->slug}, {$capa->tipo}) con {$total} elementos.");

        if ($descartados > 0) {
            $this->warn("Se descartaron {$descartados} elementos sin geometría válida.");
        }
    }

    /**
     * Importa en memoria (archivos GeoJSON y servicios sin returnIdsOnly).
     *
     * @param  array<int, array<string, mixed>>  $elementos
     */
    private function importarElementos(
        array $elementos,
        bool $esri,
        string $nombrePorDefecto,
        ?string $geometryType,
        ?string $descripcionPorDefecto,
        string $fuentePorDefecto,
    ): void {
        $candidatos = $this->candidatosNombre(null);
        $campoNombre = $this->campoNombreEnDatos($elementos, $esri, $candidatos);

        $normalizados = $this->normalizarElementos($elementos, $esri, $geometryType, $candidatos, $campoNombre);

        if ($normalizados === []) {
            throw new RuntimeException('No se pudo leer ningún elemento con geometría válida.');
        }

        $nombre = (string) ($this->option('nombre') ?: $nombrePorDefecto);
        $slug = Str::slug((string) ($this->option('capa') ?: $nombre)) ?: 'capa';
        $tipo = $this->tipoAVisual((string) ($this->option('tipo') ?: $this->tipoDesdeGeometria($geometryType, $normalizados)));

        $capa = $this->prepararCapa($slug, $this->datosCapa($nombre, $tipo, $descripcionPorDefecto, $fuentePorDefecto));

        foreach (array_chunk($normalizados, self::FILAS_POR_INSERT) as $lote) {
            DB::transaction(fn () => $this->insertarLote($capa, $lote));
        }

        $this->reportarImportacion($capa, count($normalizados), count($elementos) - count($normalizados));
    }

    /**
     * Inserta una lista de elementos ya descargados.
     *
     * @param  array<int, array<string, mixed>>  $elementos
     * @param  array<int, string>  $candidatos
     */
    private function insertarElementos(
        Capa $capa,
        array $elementos,
        bool $esri,
        ?string $geometryType,
        array $candidatos,
        ?string $campoNombre,
    ): void {
        $normalizados = $this->normalizarElementos($elementos, $esri, $geometryType, $candidatos, $campoNombre);

        foreach (array_chunk($normalizados, self::FILAS_POR_INSERT) as $lote) {
            DB::transaction(fn () => $this->insertarLote($capa, $lote));
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $elementos
     * @param  array<int, string>  $candidatos
     */
    private function campoNombreEnDatos(array $elementos, bool $esri, array $candidatos): ?string
    {
        $primero = $elementos[0] ?? [];
        $propiedades = $esri ? ($primero['attributes'] ?? []) : ($primero['properties'] ?? []);

        return $this->primerCampoDisponible(
            is_array($propiedades) ? array_keys($propiedades) : [],
            $candidatos
        );
    }

    /**
     * @param  array<int, array{nombre: string, geometry: array<string, mixed>, atributos: array<string, mixed>|null}>  $lote
     */
    private function insertarLote(Capa $capa, array $lote): void
    {
        $pdo = DB::connection()->getPdo();
        $ahora = now();

        $filas = array_map(fn (array $elemento): array => [
            'capa_id' => $capa->getKey(),
            'nombre' => $elemento['nombre'],
            'geometry' => DB::raw(
                'ST_GeomFromGeoJSON('
                .$pdo->quote(json_encode($elemento['geometry'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))
                .', 2, 4326)'
            ),
            'atributos' => $elemento['atributos'] === null
                ? null
                : json_encode($elemento['atributos'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ], $lote);

        Feature::query()->insert($filas);
    }

    /**
     * @param  array<int, array<string, mixed>>  $elementos
     * @param  array<int, string>  $candidatos
     * @return array<int, array{nombre: string, geometry: array<string, mixed>, atributos: array<string, mixed>|null}>
     */
    private function normalizarElementos(
        array $elementos,
        bool $esri,
        ?string $geometryType,
        array $candidatos,
        ?string $campoNombre,
    ): array {
        $normalizados = [];

        foreach ($elementos as $elemento) {
            $propiedades = $esri
                ? ($elemento['attributes'] ?? [])
                : ($elemento['properties'] ?? []);

            $propiedades = is_array($propiedades) ? $propiedades : [];

            $geometria = $esri
                ? $this->geometriaDesdeEsri((string) $geometryType, is_array($elemento['geometry'] ?? null) ? $elemento['geometry'] : [])
                : ($elemento['geometry'] ?? null);

            if (! is_array($geometria) || ! isset($geometria['type'], $geometria['coordinates'])) {
                continue;
            }

            $campoDeNombre = $campoNombre;

            if ($campoDeNombre === null
                || ! isset($propiedades[$campoDeNombre])
                || ! is_scalar($propiedades[$campoDeNombre])
                || trim((string) $propiedades[$campoDeNombre]) === '') {
                $campoDeNombre = $this->campoNombre($propiedades, $candidatos);
            }

            $normalizados[] = [
                'nombre' => $campoDeNombre !== null
                    ? ((string) $this->option('prefijo-nombre')).trim((string) $propiedades[$campoDeNombre])
                    : 'Elemento sin nombre',
                'geometry' => $geometria,
                'atributos' => $this->filtrarAtributos($propiedades, $campoDeNombre),
            ];
        }

        return $normalizados;
    }

    /**
     * El displayField de ArcGIS suele ser una clave (por ejemplo CVE_ENT),
     * así que los campos "de nombre" van primero y el displayField queda
     * como último recurso.
     *
     * @return array<int, string>
     */
    private function candidatosNombre(?string $displayField): array
    {
        $explicitos = array_filter(array_map('trim', explode(',', (string) $this->option('campo-nombre'))));

        return array_values(array_unique([
            ...$explicitos,
            ...self::CAMPOS_NOMBRE,
            ...($displayField !== null && $displayField !== '' ? [$displayField] : []),
        ]));
    }

    /**
     * @param  array<int, string>  $camposDisponibles
     * @param  array<int, string>  $candidatos
     */
    private function primerCampoDisponible(array $camposDisponibles, array $candidatos): ?string
    {
        foreach ($candidatos as $candidato) {
            if (in_array($candidato, $camposDisponibles, true)) {
                return $candidato;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $propiedades
     * @param  array<int, string>  $candidatos
     */
    private function campoNombre(array $propiedades, array $candidatos): ?string
    {
        foreach ($candidatos as $candidato) {
            if (isset($propiedades[$candidato]) && is_scalar($propiedades[$candidato]) && trim((string) $propiedades[$candidato]) !== '') {
                return $candidato;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $propiedades
     * @return array<string, mixed>|null
     */
    private function filtrarAtributos(array $propiedades, ?string $campoNombre): ?array
    {
        $modo = (string) $this->option('atributos');

        if ($modo === 'ninguno') {
            return null;
        }

        if ($modo === 'todos') {
            unset($propiedades[$campoNombre]);
        } else {
            $campos = array_filter(array_map('trim', explode(',', $modo)));
            $propiedades = array_intersect_key($propiedades, array_flip($campos));
        }

        // Las capas que vienen de CAD traen atributos rellenos con espacios;
        // se descartan para no mostrar filas vacías en el panel.
        $propiedades = array_filter(
            $propiedades,
            fn (mixed $valor): bool => $valor !== null && (! is_string($valor) || trim($valor) !== '')
        );

        return $propiedades === [] ? null : $propiedades;
    }

    /**
     * @param  array<string, mixed>  $geometria
     * @return array<string, mixed>|null
     */
    private function geometriaDesdeEsri(string $geometryType, array $geometria): ?array
    {
        return match ($geometryType) {
            'esriGeometryPoint' => isset($geometria['x'], $geometria['y'])
                ? ['type' => 'Point', 'coordinates' => [$geometria['x'], $geometria['y']]]
                : null,
            'esriGeometryMultipoint' => empty($geometria['points'])
                ? null
                : ['type' => 'MultiPoint', 'coordinates' => array_values($geometria['points'])],
            'esriGeometryPolyline' => $this->lineas($geometria['paths'] ?? []),
            'esriGeometryPolygon' => $this->poligonos($geometria['rings'] ?? []),
            default => throw new RuntimeException("Tipo de geometría de ArcGIS no soportado: «{$geometryType}»."),
        };
    }

    /**
     * @param  array<int, array<int, array<int, float>>>  $paths
     * @return array<string, mixed>|null
     */
    private function lineas(array $paths): ?array
    {
        $paths = array_values(array_filter(
            $paths,
            fn (mixed $path): bool => is_array($path) && count($path) >= 2
        ));

        if ($paths === []) {
            return null;
        }

        return count($paths) === 1
            ? ['type' => 'LineString', 'coordinates' => $paths[0]]
            : ['type' => 'MultiLineString', 'coordinates' => $paths];
    }

    /**
     * ArcGIS entrega los anillos exteriores en sentido horario y los
     * huecos en antihorario (área firmada negativa/positiva). Se agrupan
     * los huecos dentro de su anillo contenedor para no perderlos.
     *
     * @param  array<int, array<int, array<int, float>>>  $rings
     * @return array<string, mixed>|null
     */
    private function poligonos(array $rings): ?array
    {
        $validos = [];

        foreach ($rings as $ring) {
            $anillo = $this->cerrarAnillo($ring);

            if ($anillo !== null) {
                $validos[] = $anillo;
            }
        }

        if ($validos === []) {
            return null;
        }

        $exteriores = [];
        $huecos = [];

        foreach ($validos as $anillo) {
            if ($this->areaFirmada($anillo) <= 0) {
                $exteriores[] = ['anillo' => $anillo, 'huecos' => []];
            } else {
                $huecos[] = $anillo;
            }
        }

        if ($exteriores === []) {
            // El servicio no respeta la orientación: todo se trata como exterior.
            return [
                'type' => 'MultiPolygon',
                'coordinates' => array_map(fn (array $anillo): array => [$anillo], $validos),
            ];
        }

        foreach ($huecos as $hueco) {
            $contenedor = null;

            foreach ($exteriores as $indice => $exterior) {
                if (! $this->anilloContiene($exterior['anillo'], $hueco[0])) {
                    continue;
                }

                $areaActual = abs($this->areaFirmada($exterior['anillo']));
                $areaMejor = $contenedor !== null ? abs($this->areaFirmada($exteriores[$contenedor]['anillo'])) : null;

                if ($areaMejor === null || $areaActual < $areaMejor) {
                    $contenedor = $indice;
                }
            }

            if ($contenedor !== null) {
                $exteriores[$contenedor]['huecos'][] = $hueco;
            }
        }

        return [
            'type' => 'MultiPolygon',
            'coordinates' => array_map(
                fn (array $poligono): array => [$poligono['anillo'], ...$poligono['huecos']],
                $exteriores
            ),
        ];
    }

    /**
     * @return array<int, array{0: float, 1: float}>|null
     */
    private function cerrarAnillo(mixed $ring): ?array
    {
        if (! is_array($ring) || count($ring) < 3) {
            return null;
        }

        $anillo = [];

        foreach ($ring as $punto) {
            if (! is_array($punto) || count($punto) < 2) {
                return null;
            }

            $anillo[] = [(float) $punto[0], (float) $punto[1]];
        }

        $primero = $anillo[0];
        $ultimo = $anillo[count($anillo) - 1];

        if ($primero !== $ultimo) {
            $anillo[] = $primero;
        }

        return count($anillo) >= 4 ? $anillo : null;
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $anillo
     */
    private function areaFirmada(array $anillo): float
    {
        $suma = 0.0;
        $total = count($anillo);

        for ($i = 0; $i < $total - 1; $i++) {
            $suma += $anillo[$i][0] * $anillo[$i + 1][1] - $anillo[$i + 1][0] * $anillo[$i][1];
        }

        return $suma / 2;
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $anillo
     * @param  array{0: float, 1: float}  $punto
     */
    private function anilloContiene(array $anillo, array $punto): bool
    {
        $dentro = false;
        $total = count($anillo);

        for ($i = 0, $j = $total - 1; $i < $total; $j = $i++) {
            [$xi, $yi] = $anillo[$i];
            [$xj, $yj] = $anillo[$j];

            if ((($yi > $punto[1]) !== ($yj > $punto[1]))
                && ($punto[0] < ($xj - $xi) * ($punto[1] - $yi) / (($yj - $yi) ?: PHP_FLOAT_EPSILON) + $xi)) {
                $dentro = ! $dentro;
            }
        }

        return $dentro;
    }

    private function tipoDesdeEsri(?string $geometryType): ?string
    {
        return match ($geometryType) {
            'esriGeometryPoint', 'esriGeometryMultipoint' => 'punto',
            'esriGeometryPolyline' => 'linea',
            'esriGeometryPolygon' => 'poligono',
            default => null,
        };
    }

    /**
     * @param  array<int, array{nombre: string, geometry: array<string, mixed>, atributos: array<string, mixed>|null}>  $elementos
     */
    private function tipoDesdeGeometria(?string $geometryType, array $elementos): string
    {
        $desdeServicio = $this->tipoDesdeEsri($geometryType);

        if ($desdeServicio !== null) {
            return $desdeServicio;
        }

        $tipoGeoJson = $elementos[0]['geometry']['type'] ?? '';

        return match ($tipoGeoJson) {
            'Point', 'MultiPoint' => 'punto',
            'LineString', 'MultiLineString' => 'linea',
            'Polygon', 'MultiPolygon' => 'poligono',
            default => throw new RuntimeException("No se pudo determinar el tipo de capa a partir de la geometría «{$tipoGeoJson}»."),
        };
    }

    private function tipoAVisual(string $tipo): string
    {
        if (! in_array($tipo, ['punto', 'linea', 'poligono'], true)) {
            throw new RuntimeException('--tipo debe ser punto, linea o poligono.');
        }

        return $tipo;
    }
}
