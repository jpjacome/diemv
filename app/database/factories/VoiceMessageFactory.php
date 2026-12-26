<?php

namespace Database\Factories;

use App\Enums\VoiceMessageStatus;
use App\Models\Fan;
use App\Models\VoiceMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VoiceMessage>
 */
class VoiceMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fan_id' => Fan::factory(),
            'path' => 'voices/'.fake()->uuid().'.webm',
            'mime' => 'audio/webm',
            'size' => fake()->numberBetween(20_000, 400_000),
            'duration' => fake()->randomFloat(2, 3, 30),
            'status' => VoiceMessageStatus::Pending,
            'voice_release_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => VoiceMessageStatus::Approved, 'reviewed_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => ['status' => VoiceMessageStatus::Rejected, 'reviewed_at' => now()]);
    }
}
