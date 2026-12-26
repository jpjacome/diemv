<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Api\CitySearchController;
use App\Http\Controllers\Api\FanController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\SiteEventController;
use App\Http\Controllers\Api\SponsorLeadController;
use App\Http\Controllers\Api\VoiceMessageController;
use App\Http\Controllers\Api\WorldController;
use App\Http\Controllers\BeatsController;
use App\Http\Controllers\BottegaController;
use App\Http\Controllers\BrickLabController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TrackFileController;
use App\Http\Controllers\UnsubscribeController;
use App\Http\Controllers\VoiceFileController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingController::class)->name('home');
// its own address, to send to the press without the rest of the page
Route::get('about', AboutController::class)->name('about');
Route::get('bottega', BottegaController::class)->name('bottega');
Route::get('beats', [BeatsController::class, 'show'])->name('beats');
Route::post('beats', [BeatsController::class, 'unlock'])->name('beats.unlock');
Route::get('privacidad', PrivacyController::class)->name('privacy');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('robots.txt', fn () => response("User-agent: *\nDisallow: /admin\nDisallow: /ladrillo\nDisallow: /api/\n\nSitemap: ".route('sitemap')."\n")
    ->header('Content-Type', 'text/plain'))->name('robots');

// «No quiero recibir más correos» (signed link in every email)
Route::get('baja/{fan}', UnsubscribeController::class)->middleware('signed')->name('fans.unsubscribe');

// experiment: the page as a brick whose sides are the sections (not linked from anywhere, noindex)
Route::get('ladrillo', BrickLabController::class)->name('lab.brick');

// The landing's own endpoints. On the web stack on purpose: the sign-up and the audio share the session (CSRF + fan).
Route::prefix('api')->name('api.')->group(function () {
    Route::get('ciudades', CitySearchController::class)->middleware('throttle:search')->name('cities');
    Route::get('mundo', [WorldController::class, 'summary'])->name('world');
    Route::get('mundo/{iso2}', [WorldController::class, 'country'])->where('iso2', '[A-Za-z]{2}')->name('world.country');
    Route::get('ubicacion', LocationController::class)->middleware('throttle:search')->name('location');
    Route::get('voces', [VoiceMessageController::class, 'index'])->name('voices');
    Route::post('fans', [FanController::class, 'store'])->middleware('throttle:signup')->name('fans.store');
    Route::post('audios', [VoiceMessageController::class, 'store'])->middleware('throttle:audio')->name('audios.store');
    Route::post('auspicios', [SponsorLeadController::class, 'store'])->middleware('throttle:sponsor')->name('sponsor-leads.store');
    Route::post('eventos', SiteEventController::class)->middleware('throttle:events')->name('events.store');
});

// the songs; a beat only once its password is in
Route::get('canciones/{release}', TrackFileController::class)->name('tracks.play');
Route::get('voces/{voiceMessage}', [VoiceFileController::class, 'play'])->name('voices.play');

// the admin's player (any status); Filament's login protects it
Route::get('admin/archivo-audio/{voiceMessage}', [VoiceFileController::class, 'review'])
    ->middleware('auth')
    ->name('admin.voices.file');
