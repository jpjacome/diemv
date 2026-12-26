<?php

use App\Models\Setting;

it('explains privacy and how to have your data deleted', function () {
    Setting::put(['contact_email' => 'datos@diemv.test']);

    $this->get(route('privacy'))
        ->assertOk()
        ->assertSee('Privacidad')
        ->assertSee('mailto:datos@diemv.test', escape: false)
        ->assertSee('No quiero recibir más correos');
});

it('lists the public pages for search engines and keeps the admin out', function () {
    $this->get(route('sitemap'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml')
        ->assertSee(route('home'), escape: false)
        ->assertSee(route('privacy'), escape: false);

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /admin')
        ->assertSee('Sitemap: '.route('sitemap'));
});

it('gives link previews a title, a description and an image', function () {
    $this->get(route('home'))
        ->assertSee('<meta property="og:image" content="'.asset('og.png').'">', escape: false)
        ->assertSee('<script type="application/ld+json">{"@context":"https://schema.org","@type":"MusicGroup"', escape: false);
});
