<?php

use App\Enums\VoiceMessageStatus;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Fans\Pages\ListFans;
use App\Filament\Resources\VoiceMessages\Pages\ListVoiceMessages;
use App\Filament\Widgets\CommunityStats;
use App\Filament\Widgets\SignupsChart;
use App\Filament\Widgets\SourcesChart;
use App\Filament\Widgets\TopCitiesChart;
use App\Models\Fan;
use App\Models\Setting;
use App\Models\User;
use App\Models\VoiceMessage;
use App\Support\CsvExport;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
    $this->admin = User::factory()->create();
});

it('keeps the panel and the audio files behind the login', function () {
    $voice = VoiceMessage::factory()->create();

    $this->get('/admin')->assertRedirect(route('filament.admin.auth.login'));
    $this->get(route('admin.voices.file', $voice))->assertRedirect(route('filament.admin.auth.login'));
});

it('shows the dashboard with the community numbers', function () {
    Fan::factory()->count(3)->create(['utm_source' => 'tiktok']);
    VoiceMessage::factory()->create();

    $this->actingAs($this->admin)->get('/admin')->assertOk();

    // the widgets load lazily, so each is rendered on its own
    Livewire::test(CommunityStats::class)->assertSeeInOrder(['Personas', '4', 'Audios por revisar', '1', 'Escuchar y aprobar']);
    Livewire::test(SignupsChart::class)->assertSee('Personas nuevas por día');
    Livewire::test(TopCitiesChart::class)->assertSee('Quito, Ecuador');
    Livewire::test(SourcesChart::class)->assertSee('tiktok');
});

it('lets the team hear and download any audio, pending ones included', function () {
    Storage::disk('local')->put('voices/wait.webm', 'audio');
    $voice = VoiceMessage::factory()->create(['path' => 'voices/wait.webm']);

    $this->actingAs($this->admin)->get(route('admin.voices.file', $voice))->assertOk();
    $this->actingAs($this->admin)
        ->get(route('admin.voices.file', [$voice, 'descargar' => 1]))
        ->assertOk()
        ->assertHeader('content-disposition', "attachment; filename=diemv-audio-{$voice->id}.webm");
});

it('opens on the audios waiting for review', function () {
    $pending = VoiceMessage::factory()->create();
    $approved = VoiceMessage::factory()->approved()->create();

    $this->actingAs($this->admin);

    Livewire::test(ListVoiceMessages::class)
        ->assertCanSeeTableRecords([$pending])
        ->assertCanNotSeeTableRecords([$approved]);
});

it('approves an audio so it plays on the page', function () {
    $voice = VoiceMessage::factory()->create();

    $this->actingAs($this->admin);

    Livewire::test(ListVoiceMessages::class)
        ->callAction(TestAction::make('approve')->table($voice))
        ->assertNotified('Audio aprobado: ya suena en la página');

    expect($voice->fresh())
        ->status->toBe(VoiceMessageStatus::Approved)
        ->reviewed_by->toBe($this->admin->id);
    $this->getJson(route('api.voices'))->assertJsonPath('voices.0.id', $voice->id);
});

it('approves and discards several audios at once', function () {
    $voices = VoiceMessage::factory()->count(3)->create();

    $this->actingAs($this->admin);

    Livewire::test(ListVoiceMessages::class)
        ->selectTableRecords($voices->take(2)->pluck('id')->all())
        ->callAction(TestAction::make('rejectSelected')->table()->bulk());

    expect(VoiceMessage::where('status', VoiceMessageStatus::Rejected)->count())->toBe(2)
        ->and(VoiceMessage::where('status', VoiceMessageStatus::Pending)->count())->toBe(1);
});

it('deletes a person and their audios when they ask', function () {
    Storage::disk('local')->put('voices/mine.webm', 'audio');
    $voice = VoiceMessage::factory()->create(['path' => 'voices/mine.webm']);

    $this->actingAs($this->admin);

    Livewire::test(ListFans::class)
        ->callAction(TestAction::make('delete')->table($voice->fan));

    expect(Fan::count())->toBe(0)->and(VoiceMessage::count())->toBe(0);
    Storage::disk('local')->assertMissing('voices/mine.webm');
});

it('exports the community as a CSV that Excel in Spanish opens', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListFans::class)
        ->callAction('exportCsv')
        ->assertFileDownloaded('comunidad-diemv-'.today(Setting::TIMEZONE)->toDateString().'.csv');
});

it('puts the filtered people in the CSV', function () {
    Fan::factory()->create(['email' => 'ana@example.com', 'city_name' => 'Bogotá', 'country_code' => 'CO', 'utm_source' => 'tiktok']);
    Fan::factory()->create(['email' => 'luis@example.com', 'country_code' => 'EC']);

    ob_start();
    CsvExport::fans(Fan::where('country_code', 'CO'))->sendContent();
    $csv = ob_get_clean();

    expect($csv)
        ->toStartWith("\xEF\xBB\xBFCorreo;Ciudad;País")
        ->toContain('ana@example.com;Bogotá;Colombia;0;Sí;tiktok')
        ->not->toContain('luis@example.com');
});

it('saves the countdown and the ranking switch', function () {
    $this->actingAs($this->admin);

    Livewire::test(Settings::class)
        ->assertSchemaStateSet(['countdown_ends_at' => '2027-05-15 00:00', 'ranking_visible' => false])
        ->fillForm(['countdown_ends_at' => '2027-06-01 20:00:00', 'ranking_visible' => true])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Ajustes guardados');

    expect(Setting::get('countdown_ends_at'))->toBe('2027-06-01 20:00:00')
        ->and(Setting::get('ranking_visible'))->toBeTrue()
        ->and(Setting::countdownEndsAt()->timezoneName)->toBe('America/Guayaquil');
});

it('opens the page on «la cura para el desamor» when the team says so', function () {
    $this->actingAs($this->admin);
    $this->get(route('home'))->assertSee('<body data-stop="mapa" data-walk', escape: false);   // «inicio» is the world

    Livewire::test(Settings::class)
        ->assertSchemaStateSet(['start_on' => 'inicio'])
        ->fillForm(['start_on' => 'mensajes'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::get('start_on'))->toBe('mensajes');
    // the page still lands on the world; «¿Tienes la cura…?» opens on top of it (messages.js)
    $this->get(route('home'))->assertSee('"startOn":"mensajes"', escape: false);

    Livewire::test(Settings::class)->fillForm(['start_on' => 'musica'])->call('save')->assertHasFormErrors(['start_on']);
});

it('finds audios by email or city', function () {
    $ana = VoiceMessage::factory()->for(Fan::factory()->state(['email' => 'ana@example.com', 'city_name' => 'Lima']))->create();
    $luis = VoiceMessage::factory()->for(Fan::factory()->state(['email' => 'luis@example.com', 'city_name' => 'Quito']))->create();

    $this->actingAs($this->admin);

    Livewire::test(ListVoiceMessages::class)
        ->searchTable('lima')
        ->assertCanSeeTableRecords([$ana])
        ->assertCanNotSeeTableRecords([$luis]);
});
