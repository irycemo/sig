<?php

namespace Database\Factories;

use App\Models\Capa;
use App\Models\Feature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feature>
 */
class FeatureFactory extends Factory
{
    protected $model = Feature::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Punto dentro del recorte aproximado del estado de Michoacan.
        $lon = -104.0 + $this->faker->randomFloat(3, 0, 2.2);
        $lat = 17.9 + $this->faker->randomFloat(3, 0, 2.7);

        return [
            'capa_id' => Capa::factory(),
            'nombre' => $this->faker->streetName(),
            'geometry' => json_encode([
                'type' => 'Point',
                'coordinates' => [$lon, $lat],
            ]),
            'atributos' => [
                'clave' => $this->faker->word(),
                'valor' => $this->faker->numberBetween(1, 100),
            ],
        ];
    }

    /**
     * Coloca el punto en una coordenada fija dentro de Michoacan.
     */
    public function en(float $lon, float $lat): static
    {
        return $this->state(fn () => [
            'geometry' => json_encode([
                'type' => 'Point',
                'coordinates' => [$lon, $lat],
            ]),
        ]);
    }
}
