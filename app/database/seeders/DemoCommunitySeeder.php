<?php

namespace Database\Seeders;

use App\Enums\VoiceMessageStatus;
use App\Models\City;
use App\Models\Fan;
use App\Models\VoiceMessage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * A made-up community for local work and demos: fans in the real cities where DIEM V's audience plausibly is,
 * spread over the last 30 days, and a few audios (a short tone, not a voice) to review or already discarded; the
 * public ones are the two real voices in DemoContentSeeder, so nothing that beeps ever plays on the page. Needs the cities
 * (`php artisan diemv:import-cities`). Emails use the reserved example.test domain.
 */
class DemoCommunitySeeder extends Seeder
{
    /** Fans per country: Ecuador first, the rest of Latin America, then Spain/US (the prototype's numbers ÷ 3). */
    private const PEOPLE = [
        'EC' => 1600, 'MX' => 770, 'CO' => 550, 'PE' => 400, 'AR' => 330, 'CL' => 290, 'ES' => 250, 'US' => 230,
        'VE' => 140, 'GT' => 90, 'BO' => 80, 'CR' => 70, 'PA' => 60, 'DO' => 55, 'UY' => 50, 'PY' => 45, 'BR' => 50,
        'SV' => 40, 'HN' => 35, 'CA' => 30, 'GB' => 28, 'DE' => 24, 'FR' => 22, 'IT' => 18, 'PT' => 15, 'NL' => 13,
        'AU' => 12, 'JP' => 10, 'CH' => 10, 'SE' => 7, 'IE' => 5, 'KR' => 6, 'IN' => 7, 'ZA' => 4, 'MA' => 3,
    ];

    public function run(): void
    {
        if (City::query()->doesntExist()) {
            $this->command?->error('Primero carga las ciudades: php artisan diemv:import-cities');

            return;
        }

        mt_srand(20261215);
        $rows = [];
        $n = 0;
        foreach (self::PEOPLE as $iso2 => $people) {
            $cities = City::query()->where('country_code', $iso2)->orderByDesc('population')->limit(8)->get();
            if ($cities->isEmpty()) {
                continue;
            }
            // most people in the biggest cities, a long tail in the rest
            $weights = $cities->keys()->map(fn (int $k): float => 1 / (($k + 1) ** 1.15))->all();
            $sum = array_sum($weights);
            for ($i = 0; $i < $people; $i++) {
                $city = $cities[$this->pick($weights, $sum)];
                $at = now()->subMinutes(mt_rand(3, 30 * 24 * 60))->toDateTimeString();
                $rows[] = [
                    'email' => 'fan'.(++$n).'@example.test',
                    'city_id' => $city->id,
                    'city_name' => $city->name,
                    'country_code' => $iso2,
                    'lat' => $city->lat,
                    'lng' => $city->lng,
                    'consent_data_at' => $at,
                    'consent_news_at' => $at,
                    'referrer_host' => ['tiktok.com', 'instagram.com', null, null, 'l.facebook.com'][mt_rand(0, 4)],
                    'utm_source' => ['tiktok', 'tiktok', 'instagram', null, null][mt_rand(0, 4)],
                    'utm_medium' => null,
                    'utm_campaign' => null,
                    'created_at' => $at,
                    'updated_at' => $at,
                ];
            }
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('fans')->insertOrIgnore($chunk);
        }

        $this->seedVoices();
        $this->seedVisits();
        $this->command?->info('Comunidad de prueba: '.Fan::query()->count().' personas.');
    }

    /**
     * @param  list<float>  $weights
     */
    private function pick(array $weights, float $sum): int
    {
        $x = mt_rand() / mt_getrandmax() * $sum;
        foreach ($weights as $k => $w) {
            if (($x -= $w) <= 0) {
                return $k;
            }
        }

        return array_key_last($weights);
    }

    private function seedVoices(): void
    {
        $statuses = [...array_fill(0, 8, VoiceMessageStatus::Pending), ...array_fill(0, 5, VoiceMessageStatus::Rejected)];
        $fans = Fan::query()->inRandomOrder()->limit(count($statuses))->get();
        foreach ($fans as $k => $fan) {
            $seconds = 4 + $k % 7;
            $path = "voices/demo-{$k}.wav";
            Storage::disk('local')->put($path, self::tone($seconds, 196 + 30 * $k));
            VoiceMessage::create([
                'fan_id' => $fan->id,
                'path' => $path,
                'mime' => 'audio/wav',
                'size' => Storage::disk('local')->size($path),
                'duration' => $seconds,
                'status' => $statuses[$k],
                'voice_release_at' => $fan->created_at,
                'reviewed_at' => $statuses[$k] === VoiceMessageStatus::Pending ? null : now(),
                'plays' => $statuses[$k] === VoiceMessageStatus::Approved ? mt_rand(3, 120) : 0,
                'created_at' => $fan->created_at,
            ]);
        }
    }

    private function seedVisits(): void
    {
        $rows = [];
        for ($i = 0; $i < 9000; $i++) {
            $rows[] = [
                'type' => 'visit',
                'session_hash' => hash('sha256', (string) mt_rand()),
                'referrer_host' => ['tiktok.com', 'tiktok.com', 'instagram.com', null, 'l.facebook.com'][mt_rand(0, 4)],
                'utm_source' => ['tiktok', 'tiktok', 'instagram', null, null][mt_rand(0, 4)],
                'created_at' => now()->subMinutes(mt_rand(1, 30 * 24 * 60))->toDateTimeString(),
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('site_events')->insert($chunk);
        }
    }

    /**
     * A soft mono WAV "voice": a tone that comes and goes in syllables (about five a second, with pauses between
     * phrases), so the player has something to play and the cats' mouths have something to follow. Not a real voice.
     */
    public static function tone(int $seconds, float $hz): string
    {
        $rate = 16000;
        $samples = '';
        for ($i = 0, $n = $seconds * $rate; $i < $n; $i++) {
            $t = $i / $rate;
            $fade = min(1, $i / 1600, ($n - $i) / 1600);
            $syllable = max(0, sin(2 * M_PI * 4.6 * $t)) ** 0.7;          // ~5 syllables a second
            $phrase = fmod($t, 2.6) < 2.1 ? 1 : 0.05;                       // a short pause every phrase
            $pitch = $hz * (1 + 0.06 * sin(2 * M_PI * 0.9 * $t));          // a little intonation
            $samples .= pack('v', (int) (7000 * $fade * $syllable * $phrase * sin(2 * M_PI * $pitch * $t)) & 0xFFFF);
        }

        return 'RIFF'.pack('V', 36 + strlen($samples)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, $rate, $rate * 2, 2, 16)
            .'data'.pack('V', strlen($samples)).$samples;
    }
}
