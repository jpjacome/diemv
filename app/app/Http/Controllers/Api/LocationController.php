<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Countries;
use App\Support\VisitorLocator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __invoke(Request $request, VisitorLocator $locator): JsonResponse
    {
        $place = $locator->locate($request);

        return response()->json($place ? [...$place, 'country' => Countries::name($place['iso2'])] : null);
    }
}
