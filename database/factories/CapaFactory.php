<?php

namespace Database\Factories;

use App\Models\Capa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Capa>
 */
class CapaFactory extends Factory
{
    protected $model = Capa::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => $this->faker->city(),
            'slug' => Str::slug($this->faker->city()).'-'.$this->faker->unique()->numberBetween(1, 9999),
            'tipo' => $this->faker->randomElement(['punto', 'linea', 'poligono']),
            'color' => $this->faker->hexColor(),
            'fuente' => 'Dato de prueba',
            'descripcion' => $this->faker->sentence(),
            'orden' => $this->faker->numberBetween(0, 100),
            'visible_por_defecto' => true,
        ];
    }

    public function puntos(): static
    {
        return $this->state(fn () => ['tipo' => 'punto']);
    }

    public function poligonos(): static
    {
        return $this->state(fn () => ['tipo' => 'poligono']);
    }
}
