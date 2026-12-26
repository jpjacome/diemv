<?php

namespace Database\Factories;

use App\Models\City;
use App\Models\Fan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fan>
 */
class FanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'city_id' => null,
            'city_name' => 'Quito',
            'country_code' => 'EC',
            'lat' => -0.22985,
            'lng' => -78.52495,
            'consent_data_at' => now(),
            'consent_news_at' => now(),
        ];
    }

    public function in(City $city): static
    {
        return $this->state(fn () => [
            'city_id' => $city->id,
            'city_name' => $city->name,
            'country_code' => $city->country_code,
            'lat' => $city->lat,
            'lng' => $city->lng,
        ]);
    }
}
