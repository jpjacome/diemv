<?php

use App\Models\Fan;
use App\Models\Setting;

/** The faces of the brick on the page, in source order: data-k and the ids of the sections on each. */
function brickFaces(string $html): array
{
    preg_match_all('/<div class="face" data-k="(\d)"[^>]*>(.*?)(?=<div class="face" data-k=|<div class="cap cap-top")/s', $html, $faces, PREG_SET_ORDER);

    return array_map(function (array $face): array {
        preg_match_all('/<section class="stop[^"]*" id="([a-z]+)"/', $face[2], $ids);

        return ['k' => (int) $face[1], 'sections' => $ids[1]];
    }, $faces);
}

it('puts the sections on the two long sides and the top, leaving both ends empty so the walk never skips a face', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();
    $faces = brickFaces($html);

    // a long side (the world), the top (Música, not a face), the other long side (Sobre | the footer); the ends stay empty
    expect(array_column($faces, 'k'))->toBe([2, 3, 0, 1])
        ->and(array_column($faces, 'sections'))->toBe([['mapa'], [], ['sobre', 'pie'], []])
        ->and($html)->toContain('<section class="stop stop-top" id="musica"')
        ->and($html)->toContain('data-walk="mapa musica sobre pie"');
});

it('opens «¿Tienes la cura para el desamor?» on top of the brick, never as a stop of the walk', function () {
    $this->get(route('home'))
        ->assertDontSee('id="mensajes"', escape: false)
        ->assertSee('<dialog class="cura" id="cura" aria-labelledby="joinTitle">', escape: false)
        ->assertSee('<a class="world-voice" id="worldVoice" href="#mensajes" data-cura>', escape: false)
        ->assertSee('<a href="#mensajes" data-cura>Mensajes</a>', escape: false);
});

it('gives the world the whole side until the team switches the ranking on, then they share it', function () {
    Fan::factory()->count(2)->create(['city_name' => 'Quito']);

    $this->get(route('home'))
        ->assertSee('<section class="stop stop--oscuro" id="mapa"', escape: false)
        ->assertDontSee('id="ranking"', escape: false)
        ->assertSee('<b id="faceNo">01</b> / 04', escape: false);

    Setting::put(['ranking_visible' => true]);
    $html = $this->get(route('home'))
        ->assertSee('<section class="stop stop--oscuro stop-a" id="mapa"', escape: false)
        ->assertSee('<section class="stop stop--oscuro stop-b" id="ranking"', escape: false)
        ->assertSee('<b id="faceNo">01</b> / 05', escape: false)
        ->getContent();

    expect(brickFaces($html)[0]['sections'])->toBe(['mapa', 'ranking']);
});

it('opens on one column: the countdown line, the world, the question and the city below, the messages top right', function () {
    Setting::put(['countdown_ends_at' => now()->addDays(150)->addHour()->format('Y-m-d H:i:s')]);

    $this->get(route('home'))
        ->assertSee('<h1 class="world-line" id="heroTitle"><span id="days">150</span> días · una ciudad · un show</h1>', escape: false)
        ->assertSeeInOrder(['id="worldTop"', 'id="worldVoice" href="#mensajes" data-cura', '<h2 class="ask-title"', 'Llévalo a mi ciudad'], escape: false);
});

it('puts the small brick in the header, and it opens «Sobre DIEM V»', function () {
    $this->get(route('home'))
        ->assertSee('<a class="logo-brick" href="#sobre" data-go="sobre" aria-label="Sobre DIEM V">', escape: false);
});

it('keeps the top with the three holes for later, and lists every section in the menu', function () {
    $this->get(route('home'))
        ->assertSee('<div class="cap cap-top" aria-hidden="true"><i></i><i></i><i></i></div>', escape: false)
        ->assertSeeInOrder(['data-go="mapa"', 'href="#mensajes" data-cura', 'data-go="musica"', 'data-go="sobre"'], escape: false);
});

it('puts the footer on the other half of Sobre\'s side, a slide away, and keeps it out of the menu', function () {
    $html = $this->get(route('home'))
        ->assertSee('<section class="stop stop--oscuro stop-a" id="sobre"', escape: false)
        ->assertSee('<section class="stop stop--ladrillo stop-b" id="pie"', escape: false)
        ->assertDontSee('data-go="pie"', escape: false)
        ->getContent();

    expect($html)->toMatch('/id="pie".*?<footer class="foot">/s');
});
