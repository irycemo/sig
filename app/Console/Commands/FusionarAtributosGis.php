<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ConsultaArcGis;
use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Fusiona atributos de una capa ArcGIS dentro de una capa ya importada,
 * emparejando por clave en lugar de duplicar la geometría.
 *
 * Ejemplo: los polígonos municipales de SGC y SACPI son los mismos que los
 * de INEGI, así que en vez de importar dos capas extra se copian sus campos
 * (sgc, sacpi, red, ...) a los municipios existentes.
 */
class FusionarAtributosGis extends Command
{
    use ConsultaArcGis;

    /** IDs que se piden por consulta al servicio. */
    private const ELEMENTOS_POR_CONSULTA = 400;

    protected $signature = 'gis:fusionar-atributos
        {origen : URL de la capa ArcGIS con los atributos a fusionar}
        {--capa= : Slug de la capa destino en el SIG}
        {--clave-servicio= : Campo del servicio que identifica al elemento}
        {--clave-destino= : Atributo local con el que se compara (por defecto, la clave del servicio)}
        {--prefijo-clave= : Prefijo para armar la clave del servicio (p. ej. 16)}
        {--campos= : Campos del servicio a fusionar, separados por coma}
        {--prefijo-atributo= : Prefijo para las claves fusionadas}
        {--token= : Token para servicios protegidos (por defecto ARCGIS_TOKEN)}
        {--simular : Cuenta las coincidencias sin escribir nada}';

    protected $description = 'Fusiona atributos de una capa ArcGIS en una capa existente, por clave';

    public function handle(): int
    {
        try {
            $this->fusionar();
        } catch (RuntimeException $excepcion) {
            $this->error($excepcion->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function fusionar(): void
    {
        $capa = $this->capaDestino();
        $capaUrl = $this->urlDeLaCapa((string) $this->argument('origen'));
        $claveServicio = $this->campoObligatorio('clave-servicio');
        $claveDestino = (string) ($this->option('clave-destino') ?: $claveServicio);
        $campos = $this->campos();
        $prefijoClave = (string) $this->option('prefijo-clave');
        $prefijoAtributo = (string) $this->option('prefijo-atributo');

        $valores = $this->valoresPorClave($capaUrl, $claveServicio, $campos, $prefijoClave);

        if ($valores === []) {
            throw new RuntimeException('El servicio no devolvió elementos con la clave solicitada.');
        }

        $coincidencias = 0;
        $sinCoincidencia = [];

        Feature::query()
            ->whereBelongsTo($capa)
            ->chunkById(500, function ($features) use ($claveDestino, $valores, $prefijoAtributo, &$coincidencias, &$sinCoincidencia): void {
                foreach ($features as $feature) {
                    $atributos = $feature->atributos ?? [];
                    $clave = trim((string) ($atributos[$claveDestino] ?? ''));

                    if ($clave === '' || ! isset($valores[$clave])) {
                        $sinCoincidencia[] = $feature->nombre;

                        continue;
                    }

                    foreach ($valores[$clave] as $campo => $valor) {
                        $atributos[$prefijoAtributo.$campo] = $valor;
                    }

                    $coincidencias++;

                    if (! $this->option('simular')) {
                        $feature->atributos = $atributos;
                        $feature->save();
                    }
                }
            });

        $this->info("Capa «{$capa->nombre}»: {$coincidencias} elementos fusionados de ".count($valores).' claves en el servicio.');

        if ($sinCoincidencia !== []) {
            $muestra = array_slice($sinCoincidencia, 0, 5);

            $this->warn(count($sinCoincidencia).' elementos sin coincidencia: '.implode(', ', $muestra).(count($sinCoincidencia) > 5 ? '…' : ''));
        }

        if ($this->option('simular')) {
            $this->line('Modo --simular: no se escribió nada.');
        }
    }

    private function capaDestino(): Capa
    {
        $slug = (string) $this->option('capa');

        if ($slug === '') {
            throw new RuntimeException('Indica la capa destino con --capa=<slug>.');
        }

        $capa = Capa::query()->where('slug', $slug)->first();

        if ($capa === null) {
            throw new RuntimeException("No existe una capa con slug «{$slug}».");
        }

        return $capa;
    }

    private function urlDeLaCapa(string $origen): string
    {
        $url = rtrim($origen, '/');

        if (str_ends_with($url, '/query')) {
            $url = substr($url, 0, -strlen('/query'));
        }

        if (! preg_match('#^https?://.+/MapServer/\d+$#i', $url)) {
            throw new RuntimeException('El origen debe ser la URL de una capa concreta (…/MapServer/<id>).');
        }

        return $url;
    }

    private function campoObligatorio(string $opcion): string
    {
        $valor = trim((string) $this->option($opcion));

        if ($valor === '') {
            throw new RuntimeException("Falta --{$opcion}=<campo>.");
        }

        return $valor;
    }

    /**
     * @return array<int, string>
     */
    private function campos(): array
    {
        $campos = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('campos')))));

        if ($campos === []) {
            throw new RuntimeException('Indica los campos a fusionar con --campos=A,B,C.');
        }

        return $campos;
    }

    /**
     * @param  array<int, string>  $campos
     * @return array<string, array<string, mixed>>
     */
    private function valoresPorClave(string $capaUrl, string $claveServicio, array $campos, string $prefijoClave): array
    {
        [$ids, $campoOid] = $this->idsDeLaCapa($capaUrl, '1=1');

        if ($ids === []) {
            return [];
        }

        $valores = [];
        $consultados = array_values(array_unique([$claveServicio, ...$campos]));

        $this->output->progressStart(count(array_chunk($ids, self::ELEMENTOS_POR_CONSULTA)));

        foreach (array_chunk($ids, self::ELEMENTOS_POR_CONSULTA) as $lote) {
            $pagina = $this->obtenerJson($capaUrl.'/query', [
                'where' => $campoOid.' IN ('.implode(',', $lote).')',
                'outFields' => implode(',', $consultados),
                'returnGeometry' => 'false',
            ]);

            foreach ($pagina['features'] ?? [] as $elemento) {
                $atributos = $elemento['attributes'] ?? [];
                $clave = trim((string) ($atributos[$claveServicio] ?? ''));

                if ($clave === '') {
                    continue;
                }

                $fila = [];

                foreach ($campos as $campo) {
                    if (array_key_exists($campo, $atributos)) {
                        $fila[$campo] = $atributos[$campo];
                    }
                }

                $valores[$prefijoClave.$clave] = $fila;
            }

            $this->output->progressAdvance();
        }

        $this->output->progressFinish();

        return $valores;
    }
}
