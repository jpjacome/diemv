<?php

use App\Mail\WelcomeFan;
use App\Models\City;
use App\Models\Fan;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

it('saves the email with the chosen city and sends the welcome once', function () {
    $quito = City::factory()->named('Quito')->create();

    $this->get(route('home', ['utm_source' => 'tiktok']));

    $this->postJson(route('api.fans.store'), ['email' => ' Ana@Example.com ', 'city_id' => $quito->id, 'consent' => true])
        ->assertCreated()
        ->assertJsonPath('place.name', 'Quito')
        ->assertSessionHas('fan_id');

    expect(Fan::sole())
        ->email->toBe('ana@example.com')
        ->city_name->toBe('Quito')
        ->country_code->toBe('EC')
        ->utm_source->toBe('tiktok')
        ->consent_news_at->not->toBeNull();

    Mail::assertQueued(WelcomeFan::class, fn (WelcomeFan $mail) => $mail->hasTo('ana@example.com'));
});

it('accepts a whole country when no city was chosen', function () {
    $this->postJson(route('api.fans.store'), ['email' => 'ana@example.com', 'country_code' => 'CO', 'consent' => true])
        ->assertCreated()
        ->assertJsonPath('place.name', 'Colombia');

    expect(Fan::sole()->city_name)->toBeNull();
});

it('moves an existing email to the new place without a second welcome', function () {
    $fan = Fan::factory()->create(['email' => 'ana@example.com']);
    $lima = City::factory()->named('Lima', 'PE')->create();

    $this->postJson(route('api.fans.store'), ['email' => 'ANA@example.com', 'city_id' => $lima->id, 'consent' => true])
        ->assertOk();

    expect(Fan::count())->toBe(1)
        ->and($fan->fresh()->city_name)->toBe('Lima');
    Mail::assertNothingQueued();
});

it('needs a valid email, a place and consent', function (array $data, string $field) {
    $this->postJson(route('api.fans.store'), [...['email' => 'ana@example.com', 'country_code' => 'EC', 'consent' => true], ...$data])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(Fan::count())->toBe(0);
})->with([
    'no email' => [['email' => ''], 'email'],
    'bad email' => [['email' => 'ana@'], 'email'],
    'no place' => [['country_code' => null], 'country_code'],
    'unknown country' => [['country_code' => 'XX'], 'country_code'],
    'no consent' => [['consent' => false], 'consent'],
    'bot filled the honeypot' => [['website' => 'http://spam.test'], 'website'],
]);
