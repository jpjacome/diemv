<?php

use App\Models\Release;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

it('gives the player Released first and then Upcoming, never a beat, a hidden track or one without its mp3', function () {
    Release::factory()->upcoming()->create(['sort' => 1]);
    $song = Release::factory()->create(['title' => 'Canción publicada', 'sort' => 2]);
    Release::factory()->beat()->create(['title' => 'Beat secreto']);
    Release::factory()->hidden()->create(['title' => 'Borrador secreto']);
    Release::factory()->create(['title' => 'Sin mp3', 'audio_path' => null]);

    expect(Release::playlist()->map(fn (Release $track): string => $track->type->value)->all())->toBe(['released', 'upcoming']);

    $this->get(route('home'))
        ->assertSee(route('tracks.play', $song), escape: false)
        ->assertDontSee('Beat secreto')
        ->assertDontSee('Borrador secreto')
        ->assertDontSee('Sin mp3');
});

it('never lets the name of an upcoming track reach the page until the team reveals it', function () {
    $track = Release::factory()->upcoming()->create(['title' => 'Nombre sin anunciar', 'cover_path' => 'releases/portada.jpg']);

    $this->get(route('home'))->assertDontSee('Nombre sin anunciar')->assertDontSee('portada.jpg');

    $track->update(['show_title' => true]);
    $this->get(route('home'))->assertSee('Nombre sin anunciar');
});

it('shows the player on every page but the beats, without starting it', function () {
    foreach (['home', 'about', 'bottega'] as $page) {
        $this->get(route($page))->assertOk()->assertSee('id="jukebox"', escape: false)->assertSee('aria-label="Lista de canciones"', escape: false)->assertDontSee('autoplay');
    }
    $this->get(route('beats'))->assertOk()->assertDontSee('id="jukebox"', escape: false);
});

it('serves a published song in parts, as phones ask for it, and not a hidden one', function () {
    $song = Release::factory()->create();
    $hidden = Release::factory()->hidden()->create();
    Storage::disk('local')->put($song->audio_path, str_repeat('a', 1000));
    Storage::disk('local')->put($hidden->audio_path, 'b');

    $this->get(route('tracks.play', $song), ['Range' => 'bytes=0-99'])->assertStatus(206)->assertHeader('Content-Length', 100);
    $this->get(route('tracks.play', $hidden))->assertNotFound();
});

it('deletes the mp3 with its track, and the old one when it is replaced', function () {
    $song = Release::factory()->create(['audio_path' => 'tracks/viejo.mp3']);
    Storage::disk('local')->put('tracks/viejo.mp3', 'a');
    Storage::disk('local')->put('tracks/nuevo.mp3', 'b');

    $song->update(['audio_path' => 'tracks/nuevo.mp3']);
    Storage::disk('local')->assertMissing('tracks/viejo.mp3')->assertExists('tracks/nuevo.mp3');

    $song->delete();
    Storage::disk('local')->assertMissing('tracks/nuevo.mp3');
});
