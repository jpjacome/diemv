<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\WorldStats;
use Illuminate\View\View;

/**
 * Experiment (2026-12-15): the page as a brick. Each long side of the brick is a section; changing section zooms out,
 * turns the brick and zooms in on the next side. Same data as the landing, nothing saved from here.
 */
class BrickLabController extends Controller
{
    public function __invoke(WorldStats $stats): View
    {
        return view('ladrillo', [
            'countdownEndsAt' => Setting::countdownEndsAt(),
            'ranking' => $stats->topCities(5),
        ]);
    }
}
