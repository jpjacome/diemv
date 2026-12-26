<?php

use App\Models\Photo;
use App\Models\Setting;

it('gives About its own address, with the same text and photos as the landing', function () {
    Setting::put(['texts' => ['about.body' => "Primer párrafo.\n\nSegundo párrafo."]]);
    Photo::create(['path' => 'photos/estudio.jpg', 'alt' => 'DIEM V en el estudio']);

    $this->get('/about')
        ->assertOk()
        ->assertSee('<p>Primer párrafo.</p>', escape: false)
        ->assertSee('<p>Segundo párrafo.</p>', escape: false)
        ->assertSee('alt="DIEM V en el estudio"', escape: false)
        ->assertSee('<meta name="description" content="Primer párrafo.">', escape: false);

    $this->get(route('sitemap'))->assertSee(route('about'))->assertSee(route('bottega'))->assertDontSee('/beats');
});
