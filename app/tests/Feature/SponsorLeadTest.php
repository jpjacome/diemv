<?php

use App\Models\Sponsor;
use App\Models\SponsorLead;

it('keeps the email of who wants to sponsor, once', function () {
    $this->postJson(route('api.sponsor-leads.store'), ['email' => 'Marca@example.com'])->assertNoContent();
    $this->postJson(route('api.sponsor-leads.store'), ['email' => 'marca@example.com'])->assertNoContent();

    expect(SponsorLead::sole()->email)->toBe('marca@example.com');
});

it('turns away a bad email and the bots', function () {
    $this->postJson(route('api.sponsor-leads.store'), ['email' => 'marca'])->assertJsonValidationErrors(['email' => 'Revisa tu email.']);
    $this->postJson(route('api.sponsor-leads.store'), ['email' => 'a@example.com', 'website' => 'x'])->assertJsonValidationErrors('website');

    expect(SponsorLead::count())->toBe(0);
});

it('asks from the free space, and under the billboard of a sponsor that links to its own site', function () {
    $this->get(route('home'))->assertSee('<button class="sponsor" type="button" data-sponsor-ask', escape: false)->assertSee('Tu marca aquí');

    $sponsor = Sponsor::factory()->create(['url' => 'https://marca.example.test']);
    $this->get(route('home'))
        ->assertSee('href="https://marca.example.test" target="_blank" rel="sponsored noopener" data-sponsor="'.$sponsor->id.'"', escape: false)
        ->assertSee('<button class="sponsor-ask" type="button" data-sponsor-ask>¿Quieres auspiciar?</button>', escape: false);
});
