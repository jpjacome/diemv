<?php

use App\Models\Fan;
use App\Models\Photo;
use App\Models\Release;
use App\Models\Setting;
use App\Models\Sponsor;

it('shows the published music, with «Pronto» for what is not out yet', function () {
    Release::factory()->create(['title' => 'Primer sencillo', 'released_on' => '2026-10-01']);
    Release::factory()->ep()->upcoming()->create(['title' => 'Construcción I']);
    Release::factory()->hidden()->create(['title' => 'Borrador secreto']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['Música', 'Sencillo · 2026', 'Primer sencillo', 'EP · Pronto', 'Construcción I'])
        ->assertDontSee('Borrador secreto');
});

it('puts each release in a hole of the brick\'s top: what is out as a record, what is coming as a «?»', function () {
    Release::factory()->create(['title' => 'Primer sencillo', 'released_on' => '2026-10-01']);
    Release::factory()->ep()->upcoming()->create(['title' => 'Construcción I']);

    $this->get(route('home'))
        ->assertSeeInOrder(['<button type="button" tabindex="-1" class="disc" data-disc="0">', 'class="disc disc--coming" data-disc="1">', '<span class="disc-q">?</span>'], escape: false)
        ->assertSeeInOrder(['Primer sencillo', '<span class="sr-only">Construcción I</span>'], escape: false);
});

it('puts the running sponsor on the billboard, not one whose dates are over', function () {
    $running = Sponsor::factory()->create(['name' => 'Marca Activa']);
    Sponsor::factory()->finished()->create(['name' => 'Marca Vieja']);

    $this->get(route('home'))
        ->assertSee('Auspicia')
        ->assertSee('alt="Marca Activa"', escape: false)
        ->assertSee('data-sponsor="'.$running->id.'"', escape: false)
        ->assertDontSee('Marca Vieja');
});

it('shows only the links the team filled in, and the tickets and the song once they exist', function () {
    $this->get(route('home'))
        ->assertDontSee('data-track="instagram"', escape: false)
        ->assertDontSee('data-track="tickets"', escape: false)
        ->assertDontSee('Ya salió');

    Setting::put([
        'instagram_url' => 'https://www.instagram.com/diemv',
        'tickets_url' => 'https://entradas.example.test/diemv',
        'tickets_label' => 'Compra tu entrada',
        'song_released' => true,
        'song_url' => 'https://open.spotify.com/track/abc',
    ]);

    $this->get(route('home'))
        ->assertSee('href="https://www.instagram.com/diemv"', escape: false)
        ->assertSee('Compra tu entrada')
        ->assertSee('Ya salió')
        ->assertSee('"sameAs":["https://www.instagram.com/diemv"]', escape: false);
});

it('uses the texts the team changed and the originals for the rest', function () {
    Setting::put(['texts' => ['hero.line2' => 'Una sola ciudad.', 'audio.prompt' => 'Dinos algo que nunca dijiste.']]);

    // the line above the world drops the team's full stops and capitals: «150 días · una sola ciudad · un show»
    $this->get(route('home'))
        ->assertSee('días · una sola ciudad · un show</h1>', escape: false)
        ->assertSee('Dinos algo que nunca dijiste.');
});

it('shows the about text and the photos', function () {
    Photo::create(['path' => 'photos/estudio.jpg', 'alt' => 'DIEM V en el estudio']);

    $this->get(route('home'))
        ->assertSee('Sobre DIEM V')
        ->assertSee('alt="DIEM V en el estudio"', escape: false);
});

it('remembers someone who already left their email, so «Envía tu audio» opens the pop-up', function () {
    $fan = Fan::factory()->create(['city_name' => 'Cuenca']);

    $this->withSession(['fan_id' => $fan->id])
        ->get(route('home'))
        ->assertSee('"joinedPlace":"Cuenca"', escape: false);

    $this->flushSession()->get(route('home'))->assertSee('"joinedPlace":null', escape: false);
});

it('stands five talking heads of two bricks around the messages, in place of the cats', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    expect(substr_count($html, '<div class="head cat-'))->toBe(5)
        ->and(substr_count($html, 'images/cabezas/arriba.webp'))->toBe(5)
        ->and(substr_count($html, 'images/cabezas/abajo.webp'))->toBe(5)
        ->and(public_path('images/cabezas/arriba.webp'))->toBeFile()
        ->and(public_path('images/cabezas/abajo.webp'))->toBeFile();
});

it('plays Spotify and YouTube in the music pop-up, and links out when the link is not a player', function () {
    Release::factory()->create([
        'title' => 'Primer sencillo',
        'released_on' => '2026-10-01',
        'spotify_url' => 'https://open.spotify.com/intl-es/track/4uLU6hMCjMI75M1A2tKUQC?si=abc',
        'youtube_url' => 'https://www.youtube.com/results?search_query=DIEM+V',
    ]);

    $this->get(route('home'))->assertOk()
        ->assertSee('<dialog class="tune" id="tune"', false)
        ->assertSee('data-tune="https://open.spotify.com/embed/track/4uLU6hMCjMI75M1A2tKUQC"', false)
        ->assertSee('href="https://www.youtube.com/results?search_query=DIEM+V"', false)
        ->assertDontSee('<iframe', false);
});

it('turns a release link into its player, and nothing else', function (string $field, string $url, ?string $embed) {
    $release = Release::factory()->make([$field => $url]);

    expect($field === 'spotify_url' ? $release->spotifyEmbedUrl() : $release->youtubeEmbedUrl())->toBe($embed);
})->with([
    'a Spotify album' => ['spotify_url', 'https://open.spotify.com/album/1A2GTWGtFfWp7KSQTwWOyo', 'https://open.spotify.com/embed/album/1A2GTWGtFfWp7KSQTwWOyo'],
    'a Spotify search' => ['spotify_url', 'https://open.spotify.com/search/DIEM%20V', null],
    'a YouTube video' => ['youtube_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10s', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    'a short link' => ['youtube_url', 'https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
    'a playlist' => ['youtube_url', 'https://www.youtube.com/playlist?list=PL1234abcd', 'https://www.youtube-nocookie.com/embed/videoseries?list=PL1234abcd'],
    'a channel' => ['youtube_url', 'https://www.youtube.com/@diemv', null],
    'another site' => ['youtube_url', 'https://example.com/watch?v=dQw4w9WgXcQ', null],
]);
