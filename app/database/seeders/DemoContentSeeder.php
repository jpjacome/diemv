<?php

namespace Database\Seeders;

use App\Enums\ReleaseType;
use App\Enums\VoiceMessageStatus;
use App\Models\Fan;
use App\Models\Product;
use App\Models\Release;
use App\Models\Setting;
use App\Models\SiteEvent;
use App\Models\Sponsor;
use App\Models\VoiceMessage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Content for local work and demos until DIEM V sends theirs: test tracks for the player and the beats (password 123456), two empty products, a placeholder
 * sponsor («Tu marca aquí»), two voiced anonymous messages, social links that search for DIEM V on each network (the real profiles are still to
 * come), and a month of clicks. Safe to run again.
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedTracks();

        if (Product::query()->doesntExist()) {
            Product::create(['name' => 'Producto 1', 'price' => 0, 'sort' => 1]);
            Product::create(['name' => 'Producto 2', 'price' => 0, 'sort' => 2]);
        }

        if (blank(Setting::get('beats_password'))) {
            Setting::put(['beats_password' => '123456']);
        }

        if (Sponsor::query()->doesntExist()) {
            Storage::disk('public')->put('sponsors/demo-logo.svg', $this->placeholderLogo());
            Sponsor::create(['name' => 'Tu marca aquí', 'logo_path' => 'sponsors/demo-logo.svg', 'url' => null, 'starts_at' => now()->subDays(10), 'ends_at' => now()->addMonth()]);
        }

        if (blank(Setting::get('spotify_url'))) {
            Setting::put([
                'spotify_url' => 'https://open.spotify.com/search/DIEM%20V',
                'youtube_url' => 'https://www.youtube.com/results?search_query=DIEM+V',
                'instagram_url' => 'https://www.instagram.com/explore/search/keyword/?q=DIEM%20V',
                'tiktok_url' => 'https://www.tiktok.com/search?q=DIEM%20V',
            ]);
        }

        // the demo tones as syllables (the admin's player); they never play on the page
        VoiceMessage::query()->where('path', 'like', 'voices/demo-%')->get()
            ->each(fn (VoiceMessage $voice, int $k) => Storage::disk('local')->put($voice->path, DemoCommunitySeeder::tone((int) $voice->duration, 196 + 30 * $k)));
        VoiceMessage::query()->approved()->where('path', 'like', 'voices/demo-%')
            ->update(['status' => VoiceMessageStatus::Pending, 'reviewed_at' => null]);

        $this->seedSampleVoices();

        if (SiteEvent::query()->where('type', SiteEvent::CLICK)->doesntExist()) {
            $this->seedClicks(Sponsor::query()->first());
        }
    }

    /**
     * Something for the player to play until the team uploads the real songs: three synth loops we made, named as tests.
     */
    private function seedTracks(): void
    {
        if (Release::query()->exists()) {
            return;
        }

        $tracks = [
            [ReleaseType::Released, 'Prueba 1', 'prueba-1.mp3'],
            [ReleaseType::Released, 'Prueba 2', 'prueba-2.mp3'],
            [ReleaseType::Upcoming, 'Prueba 3', 'prueba-3.mp3'],
        ];
        for ($k = 1; $k <= 6; $k++) {
            $tracks[] = [ReleaseType::Beat, "Beat {$k}", 'prueba-'.(($k - 1) % 3 + 1).'.mp3'];
        }

        foreach ($tracks as $sort => [$type, $title, $file]) {
            $path = 'tracks/demo-'.($sort + 1).'.mp3';
            Storage::disk('local')->put($path, File::get(database_path('seeders/music/'.$file)));
            Release::create(['type' => $type, 'title' => $title, 'audio_path' => $path, 'sort' => $sort + 1]);
        }
    }

    /**
     * Two anonymous messages read by ElevenLabs voices (Ana María and Alexander, Mexican Spanish, model eleven_v3)
     * from scripts we wrote: what «Mensajes anónimos» and «Escucha a los demás» play until real ones are approved.
     * Each is from a fan already in that city who hasn't sent an audio.
     */
    private function seedSampleVoices(): void
    {
        $samples = [
            ['file' => 'ana-maria.mp3', 'city' => 'Quito', 'seconds' => 21, 'hoursAgo' => 5],
            ['file' => 'alexander.mp3', 'city' => 'Cuenca', 'seconds' => 20, 'hoursAgo' => 26],
        ];

        foreach ($samples as $sample) {
            $path = 'voices/sample-'.$sample['file'];
            if (VoiceMessage::query()->where('path', $path)->exists()) {
                continue;
            }

            $fan = Fan::query()->where('city_name', $sample['city'])->whereDoesntHave('voiceMessages')->first();
            if ($fan === null) {
                continue;
            }

            Storage::disk('local')->put($path, File::get(database_path('seeders/voices/'.$sample['file'])));
            $sentAt = now()->subHours($sample['hoursAgo']);
            $fan->voiceMessages()->create([
                'path' => $path,
                'mime' => 'audio/mpeg',
                'size' => Storage::disk('local')->size($path),
                'duration' => $sample['seconds'],
                'status' => VoiceMessageStatus::Approved,
                'voice_release_at' => $sentAt,
                'reviewed_at' => $sentAt->copy()->addHour(),
                'plays' => 0,
                'created_at' => $sentAt,
            ]);
        }
    }

    private function seedClicks(?Sponsor $sponsor): void
    {
        mt_srand(20261216);
        $rows = [];
        $add = function (string $type, ?string $subject, int $count, ?int $sponsorId = null) use (&$rows): void {
            for ($i = 0; $i < $count; $i++) {
                $rows[] = [
                    'type' => $type,
                    'subject' => $subject,
                    'sponsor_id' => $sponsorId,
                    'session_hash' => hash('sha256', (string) mt_rand()),
                    'created_at' => now()->subMinutes(mt_rand(1, 30 * 24 * 60))->toDateTimeString(),
                ];
            }
        };
        foreach (['spotify' => 410, 'youtube' => 260, 'instagram' => 180, 'tiktok' => 320] as $subject => $count) {
            $add(SiteEvent::CLICK, $subject, $count);
        }
        $add(SiteEvent::PLAY, null, 640);
        $add(SiteEvent::SHARE, null, 120);
        if ($sponsor) {
            $add(SiteEvent::SPONSOR_VIEW, null, 2300, $sponsor->id);
            $add(SiteEvent::SPONSOR_CLICK, null, 74, $sponsor->id);
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('site_events')->insert($chunk);
        }
    }

    private function placeholderLogo(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 80"><rect x="3" y="3" width="234" height="74" fill="none" stroke="#474747" stroke-width="3" stroke-dasharray="10 7"/>'
            .'<text x="120" y="50" text-anchor="middle" font-family="Helvetica, Arial, sans-serif" font-weight="700" font-size="24" fill="#474747">TU MARCA AQUÍ</text></svg>';
    }
}
