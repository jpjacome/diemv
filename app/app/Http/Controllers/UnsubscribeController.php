<?php

namespace App\Http\Controllers;

use App\Models\Fan;
use Illuminate\View\View;

/**
 * «No quiero recibir más correos», from the link in every email (signed, so it only works for that person).
 * They stay on the map; they just stop getting community emails.
 */
class UnsubscribeController extends Controller
{
    public function __invoke(Fan $fan): View
    {
        $fan->update(['consent_news_at' => null]);

        return view('pages.unsubscribed');
    }
}
