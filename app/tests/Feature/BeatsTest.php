<?php

use App\Models\Release;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Setting::put(['beats_password' => 'DIEM26']);
    $this->beat = Release::factory()->beat()->create(['title' => 'Beat 1']);
    Storage::disk('local')->put($this->beat->audio_path, 'beat');
});

it('keeps the beats behind the padlock: neither the list nor the files', function () {
    $this->get(route('beats'))->assertOk()->assertSee('Escribe la contraseña')->assertDontSee('Beat 1');
    $this->get(route('tracks.play', $this->beat))->assertForbidden();
});

it('opens with the 6 characters, two per hole, in capitals or not', function () {
    expect(substr_count($this->get(route('beats'))->getContent(), 'data-slot='))->toBe(6);
    $this->post(route('beats.unlock'), ['password' => 'diem26'])->assertRedirect(route('beats'));

    $this->get(route('beats'))->assertSee('Beat 1')->assertDontSee('Escribe la contraseña');
    $this->get(route('tracks.play', $this->beat))->assertOk();
});

it('stays closed with the wrong characters, and stops listening after too many tries', function () {
    foreach (range(1, 8) as $try) {
        $this->from(route('beats'))->post(route('beats.unlock'), ['password' => '000000'])->assertSessionHasErrors(['password' => 'Esa no es.']);
    }

    // even the right one has to wait now, also from a new session
    $this->flushSession()->post(route('beats.unlock'), ['password' => 'DIEM26'])->assertSessionHasErrors('password');
    $this->get(route('tracks.play', $this->beat))->assertForbidden();
});

it('closes again for everyone when the team changes the password', function () {
    $this->post(route('beats.unlock'), ['password' => 'DIEM26']);
    Setting::put(['beats_password' => '999999']);

    $this->get(route('beats'))->assertDontSee('Beat 1');
    $this->get(route('tracks.play', $this->beat))->assertForbidden();
});

it('cannot be opened while there is no password', function () {
    Setting::put(['beats_password' => '']);

    $this->get(route('beats'))->assertDontSee('Escribe la contraseña')->assertDontSee('Beat 1');
    $this->post(route('beats.unlock'), ['password' => ''])->assertSessionHasErrors('password');
});
