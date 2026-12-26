<?php

use App\Enums\ReleaseType;
use App\Filament\Pages\Settings;
use App\Filament\Pages\Texts;
use App\Filament\Resources\Mailings\Pages\CreateMailing;
use App\Filament\Resources\Mailings\Pages\ListMailings;
use App\Filament\Resources\Photos\Pages\ListPhotos;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Releases\Pages\CreateRelease;
use App\Filament\Resources\Releases\Pages\ListReleases;
use App\Filament\Resources\SponsorLeads\Pages\ListSponsorLeads;
use App\Filament\Resources\Sponsors\Pages\ListSponsors;
use App\Filament\Resources\VoiceMessages\Pages\ListVoiceMessages;
use App\Filament\Widgets\PlaysAndClicks;
use App\Mail\CommunityMail;
use App\Mail\VoiceUsedInShow;
use App\Models\Fan;
use App\Models\Mailing;
use App\Models\Product;
use App\Models\Release;
use App\Models\Setting;
use App\Models\SiteEvent;
use App\Models\Sponsor;
use App\Models\SponsorLead;
use App\Models\User;
use App\Models\VoiceMessage;
use App\Support\SiteCopy;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['email' => 'equipo@diemv.test']));
});

it('opens every content page', function (string $page) {
    Livewire::test($page)->assertOk();
})->with([ListReleases::class, ListPhotos::class, ListSponsors::class, ListSponsorLeads::class, ListProducts::class, ListMailings::class, Texts::class]);

it('uploads a song to the private disk', function () {
    Storage::fake('local');

    Livewire::test(CreateRelease::class)
        ->fillForm(['title' => 'Canción nueva', 'type' => ReleaseType::Released->value, 'audio_path' => UploadedFile::fake()->create('cancion.mp3', 9000, 'audio/mpeg')])
        ->call('create')
        ->assertHasNoFormErrors();

    $track = Release::sole();
    expect($track)->title->toBe('Canción nueva')->type->toBe(ReleaseType::Released)->is_published->toBeTrue()
        ->and($track->audio_path)->toStartWith('tracks/');
    Storage::disk('local')->assertExists($track->audio_path);
});

it('needs an audio file to add a track', function () {
    Livewire::test(CreateRelease::class)
        ->fillForm(['title' => 'Sin audio', 'type' => ReleaseType::Beat->value])
        ->call('create')
        ->assertHasFormErrors(['audio_path']);
});

it('adds a product to the Bottega', function () {
    Livewire::test(CreateProduct::class)
        ->fillForm(['name' => 'Camiseta', 'price' => 25, 'description' => 'De algodón.'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Product::sole())->name->toBe('Camiseta')->priceLabel()->toBe('$25');
});

it('lists who wants to sponsor and marks who got an answer', function () {
    $lead = SponsorLead::factory()->create();

    Livewire::test(ListSponsorLeads::class)
        ->assertCanSeeTableRecords([$lead])
        ->call('updateTableColumnState', 'contacted', (string) $lead->id, true);

    expect($lead->refresh()->contacted_at)->not->toBeNull();
});

it('takes a password of exactly 6 letters or digits for the beats, and the WhatsApp of the Bottega', function () {
    Livewire::test(Settings::class)
        ->fillForm(['beats_password' => '12345'])
        ->call('save')
        ->assertHasFormErrors(['beats_password'])
        ->fillForm(['beats_password' => '0A1b2C', 'whatsapp_number' => '+593 99 999 9999'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::get('beats_password'))->toBe('0A1b2C')->and(Setting::whatsappNumber())->toBe('593999999999');
});

it('saves only the texts that changed, and a blank one goes back to the original', function () {
    Livewire::test(Texts::class)
        ->fillForm(['hero__line2' => 'Una sola ciudad.', 'hero__line3' => SiteCopy::defaults()['hero.line3'], 'audio__prompt' => ''])
        ->call('save');

    expect(Setting::get('texts'))->toBe(['hero.line2' => 'Una sola ciudad.'])
        ->and(SiteCopy::get('audio.prompt'))->toBe('Un consejo, una historia, una frase o algo que te hubiera gustado escuchar cuando te rompieron el corazón.');
});

it('saves the links, the tickets and the song without touching the texts', function () {
    Setting::put(['texts' => ['hero.line2' => 'Una sola ciudad.']]);

    Livewire::test(Settings::class)
        ->fillForm([
            'tiktok_url' => 'https://www.tiktok.com/@diemv',
            'tickets_url' => 'https://entradas.example.test',
            'song_released' => true,
            'song_url' => 'https://open.spotify.com/track/abc',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::socials())->toBe(['tiktok' => 'https://www.tiktok.com/@diemv'])
        ->and(Setting::get('song_released'))->toBeTrue()
        ->and(Setting::get('texts'))->toBe(['hero.line2' => 'Una sola ciudad.']);
});

it('asks for the song link when the song is marked as out', function () {
    Livewire::test(Settings::class)
        ->fillForm(['song_released' => true, 'song_url' => ''])
        ->call('save')
        ->assertHasFormErrors(['song_url']);
});

it('shows how many saw the sponsor and clicked, for their report', function () {
    $sponsor = Sponsor::factory()->create(['name' => 'Marca Activa']);
    SiteEvent::insert([
        ...array_fill(0, 40, ['type' => SiteEvent::SPONSOR_VIEW, 'sponsor_id' => $sponsor->id, 'created_at' => now()]),
        ...array_fill(0, 2, ['type' => SiteEvent::SPONSOR_CLICK, 'sponsor_id' => $sponsor->id, 'created_at' => now()]),
    ]);

    Livewire::test(ListSponsors::class)->assertSeeInOrder(['Marca Activa', 'En la página', '40', '2', '5,0 %']);
    Livewire::test(PlaysAndClicks::class)->assertSee('Marca Activa')->assertSee('40 lo vieron · 2 clics');
});

it('starts a mailing from a template, tests it and sends it to the community', function () {
    Mail::fake();
    Fan::factory()->count(2)->create();

    Livewire::test(CreateMailing::class)
        ->fillForm(['template' => 'recetario'])
        ->assertSchemaStateSet(['subject' => 'Tu recetario de curas para el desamor · DIEM V'])
        ->call('create')
        ->assertHasNoFormErrors();
    $mailing = Mailing::sole();

    Livewire::test(ListMailings::class)->callAction(TestAction::make('test')->table($mailing));
    Mail::assertSent(CommunityMail::class, fn (CommunityMail $mail) => $mail->hasTo('equipo@diemv.test'));

    Livewire::test(ListMailings::class)->callAction(TestAction::make('send')->table($mailing));
    Mail::assertQueued(CommunityMail::class, 2);
    expect($mailing->fresh()->recipients)->toBe(2);
});

it('tells the fan when their voice is used in the show', function () {
    Mail::fake();
    $voice = VoiceMessage::factory()->approved()->create();

    Livewire::test(ListVoiceMessages::class, ['activeTab' => 'approved'])
        ->callAction(TestAction::make('usedInShow')->table($voice));

    expect($voice->fresh()->isUsedInShow())->toBeTrue();
    Mail::assertQueued(VoiceUsedInShow::class, fn (VoiceUsedInShow $mail) => $mail->hasTo($voice->fan->email));
});
