<?php

namespace App\Http\Controllers;

use App\Enums\ReleaseType;
use App\Models\Release;
use App\Models\Setting;
use App\Support\SiteCopy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * «DIEM V Beats»: a padlock with one 6-character password for everyone (set in Ajustes), then the list of beats. For
 * listening only. The check is on the server, and wrong tries are limited per IP address: the password is
 * short and shared. Capitals don't matter.
 */
class BeatsController extends Controller
{
    private const SESSION_KEY = 'beats_key';

    private const MAX_TRIES = 8;

    private const TRIES_SECONDS = 900;

    public function show(Request $request): View
    {
        $isOpen = self::isOpen($request);

        return view('pages.beats', [
            't' => SiteCopy::all(),
            'isOpen' => $isOpen,
            'hasPassword' => filled(Setting::get('beats_password')),
            'beats' => $isOpen
                ? Release::query()->forPage()->where('type', ReleaseType::Beat)->whereNotNull('audio_path')->get()
                : collect(),
        ]);
    }

    public function unlock(Request $request): RedirectResponse
    {
        $limitKey = 'beats:'.$request->ip();

        if (RateLimiter::tooManyAttempts($limitKey, self::MAX_TRIES)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limitKey) / 60);
            throw ValidationException::withMessages(['password' => "Demasiados intentos. Prueba otra vez en {$minutes} min."]);
        }

        $password = (string) Setting::get('beats_password');
        $typed = $request->string('password')->trim()->upper()->toString();

        if ($password === '' || ! hash_equals(Str::upper($password), $typed)) {
            RateLimiter::hit($limitKey, self::TRIES_SECONDS);
            throw ValidationException::withMessages(['password' => 'Esa no es.']);
        }

        RateLimiter::clear($limitKey);
        $request->session()->put(self::SESSION_KEY, self::key($password));

        return redirect()->route('beats');
    }

    /**
     * This visitor typed the password that's set now (changing it in Ajustes closes the list for everyone).
     */
    public static function isOpen(Request $request): bool
    {
        $password = (string) Setting::get('beats_password');

        return $password !== '' && hash_equals(self::key($password), (string) $request->session()->get(self::SESSION_KEY));
    }

    private static function key(string $password): string
    {
        return hash_hmac('sha256', $password, (string) config('app.key'));
    }
}
