<?php

namespace App\Http\Controllers;

use App\Models\Fan;
use App\Models\Photo;
use App\Models\Release;
use App\Models\Setting;
use App\Models\SiteEvent;
use App\Models\Sponsor;
use App\Support\Attribution;
use App\Support\SiteCopy;
use App\Support\WorldStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class LandingController extends Controller
{
    /** Link previews and crawlers aren't visits. */
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|discord|headless/i';

    public function __invoke(Request $request, WorldStats $stats): View
    {
        Attribution::capture($request);

        if (! preg_match(self::BOTS, (string) $request->userAgent())) {
            $from = Attribution::get($request);
            SiteEvent::create([
                'type' => SiteEvent::VISIT,
                'session_hash' => Attribution::sessionHash($request),
                'referrer_host' => $from['referrer_host'],
                'utm_source' => $from['utm_source'],
            ]);
        }

        $rankingVisible = (bool) Setting::get('ranking_visible');
        $shareImage = Setting::get('share_image_path');
        // someone who already left their email (this visit or an earlier one): «Envía tu audio» goes straight to the pop-up
        $fan = Fan::find($request->session()->get('fan_id'));

        return view('landing', [
            'countdownEndsAt' => Setting::countdownEndsAt(),
            'startOn' => Setting::get('start_on') === 'mensajes' ? 'mensajes' : 'mapa',   // «inicio» is the world (section #mapa)
            'ranking' => $rankingVisible ? $stats->topCities() : null,
            'rankingCityCount' => $rankingVisible ? $stats->cityCount() : null,
            't' => SiteCopy::all(),
            'releases' => Release::query()->forPage()->get(),
            'photos' => Photo::query()->orderBy('sort')->get(),
            'sponsor' => Sponsor::current(),
            'socials' => Setting::socials(),
            'tickets' => filled(Setting::get('tickets_url'))
                ? ['url' => Setting::get('tickets_url'), 'label' => Setting::get('tickets_label') ?: 'Entradas']
                : null,
            'song' => Setting::get('song_released') && filled(Setting::get('song_url')) ? Setting::get('song_url') : null,
            'shareImage' => $shareImage ? Storage::disk('public')->url($shareImage) : asset('og.png'),
            'joinedPlace' => $fan ? ($fan->city_name ?? $fan->countryName()) : null,
        ]);
    }
}
