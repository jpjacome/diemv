<?php

namespace Database\Factories;

use App\Models\Mailing;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Mailing>
 */
class MailingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject' => 'La canción ya salió · DIEM V',
            'heading' => 'La canción ya salió.',
            'body' => "La hicimos con sus voces.\n\nGracias por ser parte de esto.",
            'button_label' => 'Escúchala',
            'button_url' => 'https://open.spotify.com/',
        ];
    }

    public function sent(): static
    {
        return $this->state(fn (): array => ['sent_at' => now(), 'recipients' => 10]);
    }
}
