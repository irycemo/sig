<?php

namespace Tests\Feature\Console;

use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FusionarAtributosGisTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Simula el servicio de SGC: IDs y atributos sin geometría.
     */
    private function simularServicioSgc(): void
    {
        Http::fake(function (Request $request) {
            $consulta = [];
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $consulta);

            if (($consulta['returnIdsOnly'] ?? null) === 'true') {
                return Http::response(['objectIdFieldName' => 'FID', 'objectIds' => [1, 2, 3]]);
            }

            return Http::response([
                'features' => [
                    ['attributes' => ['CVE_MUN' => '001', 'sgc' => 1, 'sacpi' => 0, 'red' => 1]],
                    ['attributes' => ['CVE_MUN' => '002', 'sgc' => 0, 'sacpi' => 1, 'red' => 0]],
                    ['attributes' => ['CVE_MUN' => '099', 'sgc' => 1, 'sacpi' => 1, 'red' => 1]],
                ],
            ]);
        });
    }

    /**
     * @return array<int, Feature>
     */
    private function municipiosDePrueba(): array
    {
        $capa = Capa::factory()->poligonos()->create([
            'nombre' => 'Municipios de Michoacán',
            'slug' => 'municipios-michoacan',
        ]);

        return [
            Feature::factory()->for($capa)->create([
                'nombre' => 'Acuitzio',
                'atributos' => ['Clave INEGI' => '16001', 'Población' => 1000],
            ]),
            Feature::factory()->for($capa)->create([
                'nombre' => 'Aguililla',
                'atributos' => ['Clave INEGI' => '16002', 'Población' => 2000],
            ]),
        ];
    }

    public function test_fusiona_atributos_del_servicio_en_la_capa_existente(): void
    {
        [$acuitzio, $aguililla] = $this->municipiosDePrueba();
        $this->simularServicioSgc();

        $this->artisan('gis:fusionar-atributos', [
            'origen' => 'https://ejemplo.test/SGCv2FileSd/SGCv2/MapServer/1',
            '--capa' => 'municipios-michoacan',
            '--clave-servicio' => 'CVE_MUN',
            '--clave-destino' => 'Clave INEGI',
            '--prefijo-clave' => '16',
            '--campos' => 'sgc,sacpi,red',
        ])
            ->expectsOutputToContain('2 elementos fusionados')
            ->assertExitCode(Command::SUCCESS);

        $acuitzio->refresh();
        $aguililla->refresh();

        $this->assertSame(1, $acuitzio->atributos['sgc']);
        $this->assertSame(0, $acuitzio->atributos['sacpi']);
        $this->assertSame('16001', $acuitzio->atributos['Clave INEGI']);
        $this->assertSame(1000, $acuitzio->atributos['Población'], 'los atributos previos se conservan');
        $this->assertSame(1, $aguililla->atributos['sacpi']);
    }

    public function test_simular_no_escribe_nada(): void
    {
        [$acuitzio] = $this->municipiosDePrueba();
        $this->simularServicioSgc();

        $this->artisan('gis:fusionar-atributos', [
            'origen' => 'https://ejemplo.test/SGCv2FileSd/SGCv2/MapServer/1',
            '--capa' => 'municipios-michoacan',
            '--clave-servicio' => 'CVE_MUN',
            '--clave-destino' => 'Clave INEGI',
            '--prefijo-clave' => '16',
            '--campos' => 'sgc,sacpi',
            '--simular' => true,
        ])
            ->expectsOutputToContain('2 elementos fusionados')
            ->assertExitCode(Command::SUCCESS);

        $this->assertArrayNotHasKey('sgc', $acuitzio->refresh()->atributos);
    }

    public function test_falla_si_la_capa_destino_no_existe(): void
    {
        $this->artisan('gis:fusionar-atributos', [
            'origen' => 'https://ejemplo.test/SGCv2FileSd/SGCv2/MapServer/1',
            '--capa' => 'no-existe',
            '--clave-servicio' => 'CVE_MUN',
            '--campos' => 'sgc',
        ])->assertExitCode(Command::FAILURE);

        $this->assertDatabaseCount('features', 0);
    }

    public function test_exige_la_clave_y_los_campos(): void
    {
        Capa::factory()->poligonos()->create(['slug' => 'municipios-michoacan']);

        $this->artisan('gis:fusionar-atributos', [
            'origen' => 'https://ejemplo.test/SGCv2FileSd/SGCv2/MapServer/1',
            '--capa' => 'municipios-michoacan',
            '--campos' => 'sgc',
        ])->assertExitCode(Command::FAILURE);

        $this->artisan('gis:fusionar-atributos', [
            'origen' => 'https://ejemplo.test/SGCv2FileSd/SGCv2/MapServer/1',
            '--capa' => 'municipios-michoacan',
            '--clave-servicio' => 'CVE_MUN',
        ])->assertExitCode(Command::FAILURE);
    }
}
