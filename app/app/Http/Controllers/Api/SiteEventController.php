<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSiteEventRequest;
use App\Models\SiteEvent;
use App\Models\Sponsor;
use App\Models\VoiceMessage;
use App\Support\Attribution;
use Illuminate\Http\Response;

/**
 * Plays, shares, clicks out and the sponsor's views and clicks, for the admin's stats.
 */
class SiteEventController extends Controller
{
    public function __invoke(StoreSiteEventRequest $request): Response
    {
        $voice = $request->filled('voice_message_id')
            ? VoiceMessage::query()->approved()->find($request->integer('voice_message_id'))
            : null;

        $sponsor = $request->filled('sponsor_id')
            ? Sponsor::query()->running()->find($request->integer('sponsor_id'))
            : null;
        $type = $request->input('type');

        abort_if(in_array($type, [SiteEvent::SPONSOR_VIEW, SiteEvent::SPONSOR_CLICK], true) && $sponsor === null, 404);

        if ($type === SiteEvent::PLAY) {
            abort_if($voice === null, 404);
            $voice->increment('plays');
        }

        SiteEvent::create([
            'type' => $type,
            'subject' => $type === SiteEvent::CLICK ? $request->input('subject') : null,
            'voice_message_id' => $voice?->id,
            'sponsor_id' => $sponsor?->id,
            'session_hash' => Attribution::sessionHash($request),
            'utm_source' => Attribution::get($request)['utm_source'],
            'referrer_host' => Attribution::get($request)['referrer_host'],
        ]);

        return response()->noContent();
    }
}
