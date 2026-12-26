<?php

use App\Models\Fan;

it('shows the brick experiment with its sections in walking order and the ranking', function () {
    Fan::factory()->count(2)->create(['city_name' => 'Quito']);

    $this->get(route('lab.brick'))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex">', escape: false)
        ->assertSeeInOrder(['id="inicio"', 'id="mapa"', 'id="ranking"', 'id="la-cura"', 'id="voces"'], escape: false)
        ->assertSee('Quito');
});

it('keeps the top with the holes and the other end free of sections', function () {
    $html = $this->get(route('lab.brick'))->assertOk()->getContent();

    expect($html)
        ->toContain('<div class="cap cap-top" aria-hidden="true"><i></i><i></i><i></i></div>')
        ->toContain('<div class="face face-free" data-k="3" aria-hidden="true"></div>')
        ->and(substr_count($html, '<section class="stop'))->toBe(5);
});
