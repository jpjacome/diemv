<?php

namespace Database\Factories;

use App\Models\City;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<City>
 */
class CityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city();

        return [
            'geonames_id' => fake()->unique()->numberBetween(1, 9_999_999),
            'name' => $name,
            'country_code' => 'EC',
            'admin1' => null,
            'lat' => fake()->latitude(),
            'lng' => fake()->longitude(),
            'population' => fake()->numberBetween(15_000, 3_000_000),
            'search' => City::fold($name),
        ];
    }

    public function named(string $name, string $countryCode = 'EC', int $population = 100_000): static
    {
        return $this->state(fn () => [
            'name' => $name,
            'country_code' => $countryCode,
            'population' => $population,
            'search' => City::fold($name),
        ]);
    }
}
