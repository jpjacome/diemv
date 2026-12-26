<?php

use App\Enums\VoiceMessageStatus;
use App\Models\Fan;
use App\Models\SiteEvent;
use App\Models\VoiceMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(fn () => Storage::fake('local'));

function audioUpload(array $overrides = []): array
{
    return [
        'audio' => UploadedFile::fake()->create('voz.webm', 120, 'audio/webm'),
        'duration' => 7.4,
        'voice_release' => true,
        ...$overrides,
    ];
}

it('saves the audio privately as pending for the fan who just signed up', function () {
    $fan = Fan::factory()->create();

    $this->withSession(['fan_id' => $fan->id])
        ->post(route('api.audios.store'), audioUpload(), ['Accept' => 'application/json'])
        ->assertCreated();

    $voice = VoiceMessage::sole();
    expect($voice)
        ->fan_id->toBe($fan->id)
        ->status->toBe(VoiceMessageStatus::Pending)
        ->duration->toBe(7.4)
        ->voice_release_at->not->toBeNull();
    Storage::disk('local')->assertExists($voice->path);
});

it('needs the email first', function () {
    $this->post(route('api.audios.store'), audioUpload(), ['Accept' => 'application/json'])->assertForbidden();

    expect(VoiceMessage::count())->toBe(0);
});

it('rejects what is not an audio, too long, or without the voice release', function (array $overrides, string $field) {
    $fan = Fan::factory()->create();

    $this->withSession(['fan_id' => $fan->id])
        ->post(route('api.audios.store'), audioUpload($overrides), ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'a pdf' => [['audio' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')], 'audio'],
    'over 10 MB' => [['audio' => UploadedFile::fake()->create('voz.webm', 11_000, 'audio/webm')], 'audio'],
    'over 30 seconds' => [['duration' => 45], 'duration'],
    'no voice release' => [['voice_release' => false], 'voice_release'],
]);

it('lets the public hear approved audios only', function () {
    Storage::disk('local')->put('voices/ok.webm', 'audio');
    Storage::disk('local')->put('voices/wait.webm', 'audio');
    $approved = VoiceMessage::factory()->approved()->create(['path' => 'voices/ok.webm']);
    $pending = VoiceMessage::factory()->create(['path' => 'voices/wait.webm']);

    $this->getJson(route('api.voices'))
        ->assertOk()
        ->assertJsonCount(1, 'voices')
        ->assertJsonPath('voices.0.id', $approved->id)
        ->assertDontSee($approved->fan->email);

    $this->get(route('voices.play', $approved))->assertOk();
    $this->get(route('voices.play', $pending))->assertNotFound();
});

it('counts plays of approved audios', function () {
    $voice = VoiceMessage::factory()->approved()->create();
    $pending = VoiceMessage::factory()->create();

    $this->postJson(route('api.events.store'), ['type' => 'play', 'voice_message_id' => $voice->id])->assertNoContent();
    $this->postJson(route('api.events.store'), ['type' => 'play', 'voice_message_id' => $pending->id])->assertNotFound();

    expect($voice->fresh()->plays)->toBe(1)
        ->and(SiteEvent::where('type', SiteEvent::PLAY)->count())->toBe(1);
});

it('removes the files when a fan asks to be deleted', function () {
    Storage::disk('local')->put('voices/mine.webm', 'audio');
    $voice = VoiceMessage::factory()->create(['path' => 'voices/mine.webm']);

    $voice->fan->delete();

    expect(VoiceMessage::count())->toBe(0);
    Storage::disk('local')->assertMissing('voices/mine.webm');
});
