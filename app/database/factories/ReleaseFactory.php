<?php

namespace Database\Factories;

use App\Enums\ReleaseType;
use App\Models\Release;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Release>
 */
class ReleaseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => ReleaseType::Released,
            'title' => ucfirst(fake()->words(2, true)),
            'audio_path' => 'tracks/'.fake()->uuid().'.mp3',
            'spotify_url' => 'https://open.spotify.com/track/'.fake()->regexify('[A-Za-z0-9]{22}'),
            'youtube_url' => 'https://www.youtube.com/watch?v='.fake()->regexify('[A-Za-z0-9]{11}'),
            'released_on' => fake()->dateTimeBetween('-1 year', '-1 week'),
            'is_published' => true,
            'sort' => 0,
        ];
    }

    public function beat(): static
    {
        return $this->state(fn (): array => ['type' => ReleaseType::Beat, 'spotify_url' => null, 'youtube_url' => null]);
    }

    /**
     * Not out yet: a preview, unnamed until the team reveals it.
     */
    public function upcoming(): static
    {
        return $this->state(fn (): array => ['type' => ReleaseType::Upcoming, 'released_on' => null, 'spotify_url' => null, 'youtube_url' => null]);
    }

    public function hidden(): static
    {
        return $this->state(fn (): array => ['is_published' => false]);
    }
}
