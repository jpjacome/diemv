<?php

use App\Enums\ReleaseType;
use App\Filament\Pages\Settings;
use App\Filament\Pages\Texts;
use App\Filament\Resources\Mailings\Pages\CreateMailing;
use App\Filament\Resources\Mailings\Pages\ListMailings;
use App\Filament\Resources\Photos\Pages\ListPhotos;
use App\Filament\Resources\Releases\Pages\CreateRelease;
use App\Filament\Resources\Releases\Pages\ListReleases;
use App\Filament\Resources\Sponsors\Pages\ListSponsors;
use App\Filament\Resources\VoiceMessages\Pages\ListVoiceMessages;
use App\Filament\Widgets\PlaysAndClicks;
use App\Mail\CommunityMail;
use App\Mail\VoiceUsedInShow;
use App\Models\Fan;
use App\Models\Mailing;
use App\Models\Release;
use App\Models\Setting;
use App\Models\SiteEvent;
use App\Models\Sponsor;
use App\Models\User;
use App\Models\VoiceMessage;
use App\Support\SiteCopy;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['email' => 'equipo@diemv.test']));
});

it('opens every content page', function (string $page) {
    Livewire::test($page)->assertOk();
})->with([ListReleases::class, ListPhotos::class, ListSponsors::class, ListMailings::class, Texts::class]);

it('adds a release to the music section', function () {
    Livewire::test(CreateRelease::class)
        ->fillForm(['title' => 'Construcción I', 'type' => ReleaseType::Ep->value, 'spotify_url' => 'https://open.spotify.com/album/x'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Release::sole())->title->toBe('Construcción I')->type->toBe(ReleaseType::Ep)->is_published->toBeTrue();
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
