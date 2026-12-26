<?php

use App\Models\SiteEvent;
use App\Models\Sponsor;

it('counts clicks out by where they go', function () {
    $this->postJson(route('api.events.store'), ['type' => 'click', 'subject' => 'spotify'])->assertNoContent();
    $this->postJson(route('api.events.store'), ['type' => 'click', 'subject' => 'tickets'])->assertNoContent();

    expect(SiteEvent::where('type', SiteEvent::CLICK)->pluck('subject')->all())->toBe(['spotify', 'tickets']);
});

it('only counts clicks to places the page links to', function () {
    $this->postJson(route('api.events.store'), ['type' => 'click', 'subject' => 'myspace'])->assertJsonValidationErrors('subject');
    $this->postJson(route('api.events.store'), ['type' => 'click'])->assertJsonValidationErrors('subject');
});

it('counts views and clicks for the sponsor on the billboard', function () {
    $sponsor = Sponsor::factory()->create();

    $this->postJson(route('api.events.store'), ['type' => 'sponsor_view', 'sponsor_id' => $sponsor->id])->assertNoContent();
    $this->postJson(route('api.events.store'), ['type' => 'sponsor_click', 'sponsor_id' => $sponsor->id])->assertNoContent();

    expect($sponsor->events()->pluck('type')->all())->toBe(['sponsor_view', 'sponsor_click']);
});

it('ignores views for a sponsor that is not on the page', function () {
    $old = Sponsor::factory()->finished()->create();

    $this->postJson(route('api.events.store'), ['type' => 'sponsor_view', 'sponsor_id' => $old->id])->assertNotFound();
    expect(SiteEvent::count())->toBe(0);
});
