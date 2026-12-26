<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Countries;
use App\Support\WorldStats;
use Illuminate\Http\JsonResponse;

/**
 * Counts for the globe and the hero («16.213 personas en 62 países»), and a country's panel.
 */
class WorldController extends Controller
{
    public function summary(WorldStats $stats): JsonResponse
    {
        return response()->json($stats->summary());
    }

    public function country(string $iso2, WorldStats $stats): JsonResponse
    {
        abort_unless(Countries::exists($iso2), 404);

        return response()->json($stats->country($iso2));
    }
}
