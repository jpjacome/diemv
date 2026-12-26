<?php

use App\Models\City;
use App\Models\Fan;
use App\Models\Photo;
use App\Models\Release;
use App\Models\Setting;
use App\Models\Sponsor;

it('makes the brick a speaker with three holes: Released, Upcoming… and DIEM V Beats, which is a page of its own', function () {
    Release::factory()->create(['title' => 'Canción publicada']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['id="musicTitle">Música</h2>', 'class="disc" data-shelf="released"', 'class="disc" data-shelf="upcoming"', 'class="disc" data-shelf="beat"'], escape: false)
        ->assertSeeInOrder(['>Released</button>', 'disabled>Upcoming…</button>', '<a href="'.route('beats').'">DIEM V Beats</a>'], escape: false);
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
        ->assertSee('id="aboutTitle">About</h2>', escape: false)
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

it('shows the cities that have joined without saying when', function () {
    [$quito, $cuenca] = [City::factory()->create(['name' => 'Quito']), City::factory()->create(['name' => 'Cuenca'])];
    Fan::factory()->create(['city_id' => $quito->id, 'city_name' => 'Quito', 'created_at' => now()->subDay()]);
    Fan::factory()->count(2)->create(['city_id' => $cuenca->id, 'city_name' => 'Cuenca']);

    $this->get(route('home'))->assertSee('Ciudades que se han unido')->assertDontSee('se sumó');
    // whole places, so clicking one picks it like the search does
    $this->getJson(route('api.world'))
        ->assertJsonPath('cities.*.name', ['Cuenca', 'Quito'])
        ->assertJsonPath('cities.0', $cuenca->toPlace())
        ->assertJsonMissingPath('recent');
});

it('asks for the email in the order the team wants: email, message, «acepto», button', function () {
    $this->get(route('home'))->assertSeeInOrder(['id="email"', 'Noticias del show', 'id="consent"', 'Quiero estar ahí'], escape: false);
});
