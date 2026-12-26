<?php

use App\Mail\CommunityMail;
use App\Mail\VoiceReceived;
use App\Models\Fan;
use App\Models\Mailing;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(fn () => Mail::fake());

it('confirms by email that the audio arrived', function () {
    Storage::fake('local');
    $fan = Fan::factory()->create(['email' => 'voz@example.test']);

    $this->withSession(['fan_id' => $fan->id])->post(route('api.audios.store'), [
        'audio' => UploadedFile::fake()->create('voz.webm', 120, 'audio/webm'),
        'duration' => 6,
        'voice_release' => true,
    ], ['Accept' => 'application/json'])->assertCreated();

    Mail::assertQueued(VoiceReceived::class, fn (VoiceReceived $mail) => $mail->hasTo('voz@example.test'));
});

it('sends a community email once, only to the people who accepted news', function () {
    Fan::factory()->count(3)->create();
    Fan::factory()->create(['consent_news_at' => null]);
    $mailing = Mailing::factory()->create();

    expect($mailing->send(User::factory()->create()))->toBe(3)
        ->and($mailing->fresh())->isSent()->toBeTrue()->recipients->toBe(3);
    Mail::assertQueuedCount(3);

    expect(fn () => $mailing->send(User::factory()->create()))->toThrow(HttpException::class);
    Mail::assertQueuedCount(3);
});

it('writes the community email with its paragraphs, button and the unsubscribe link', function () {
    $fan = Fan::factory()->create();
    $mailing = Mailing::factory()->create([
        'heading' => 'La canción ya salió.',
        'body' => "Primer párrafo.\n\nSegundo párrafo.",
        'button_label' => 'Escúchala',
        'button_url' => 'https://open.spotify.com/track/abc',
    ]);

    (new CommunityMail($mailing, $fan))
        ->assertSeeInOrderInHtml(['La canción ya salió.', 'Primer párrafo.', 'Segundo párrafo.', 'Escúchala', 'No quiero recibir más correos'])
        ->assertSeeInHtml('https://open.spotify.com/track/abc');
});

it('stops the emails from the signed link, and only from it', function () {
    $fan = Fan::factory()->create();

    $this->get(route('fans.unsubscribe', $fan))->assertForbidden();
    expect($fan->fresh()->consent_news_at)->not->toBeNull();

    $this->get($fan->unsubscribeUrl())->assertOk()->assertSee('Ya no te escribimos');
    expect($fan->fresh()->consent_news_at)->toBeNull()
        ->and(Mailing::audience()->count())->toBe(0);
});
