<?php

use App\Models\Fan;
use App\Models\Setting;
use App\Models\SiteEvent;
use Illuminate\Support\Carbon;

afterEach(fn () => Carbon::setTestNow());

it('counts down to the date set in the admin', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-15 12:00', Setting::TIMEZONE));
    Setting::put(['countdown_ends_at' => '2027-01-15 12:00:00']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<span id="days">31</span> días · una ciudad · un show', escape: false);
});

it('records a visit with where it came from', function () {
    $this->get(route('home', ['utm_source' => 'tiktok', 'utm_campaign' => 'teaser']))->assertOk();

    expect(SiteEvent::sole())
        ->type->toBe(SiteEvent::VISIT)
        ->utm_source->toBe('tiktok');
});

it('does not count link previews as visits', function () {
    $this->withHeader('User-Agent', 'WhatsApp/2.23 A')->get(route('home'))->assertOk();

    expect(SiteEvent::count())->toBe(0);
});

it('hides the city ranking until the team turns it on', function () {
    Fan::factory()->count(3)->create(['city_name' => 'Quito']);

    $this->get(route('home'))->assertDontSee('¿A dónde nos vamos?');

    Setting::put(['ranking_visible' => true]);

    $this->get(route('home'))->assertSee('¿A dónde nos vamos?')->assertSee('Quito');
});

it('gives the globe counts per country and never who', function () {
    Fan::factory()->count(2)->create(['country_code' => 'EC']);
    Fan::factory()->create(['country_code' => 'CO', 'city_name' => 'Bogotá']);

    $this->getJson(route('api.world'))
        ->assertOk()
        ->assertJsonPath('total', 3)
        ->assertJsonPath('countries', 2)
        ->assertJsonPath('visits.EC', 2)
        ->assertDontSee('@');

    $this->getJson(route('api.world.country', 'co'))->assertOk()->assertJsonPath('visits', 1);
    $this->getJson(route('api.world.country', 'XX'))->assertNotFound();
});
