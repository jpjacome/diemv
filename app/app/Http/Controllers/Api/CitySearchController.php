<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Support\Countries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The «Escribe tu ciudad» search: GeoNames cities (any city over 15,000 people), plus whole countries.
 */
class CitySearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q'));
        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $cities = City::query()->matching(mb_substr($term, 0, 60))->limit(6)->get()
            ->map(fn (City $city): array => [
                'type' => 'city',
                'id' => $city->id,
                'name' => $city->name,
                'sub' => $city->countryName(),
                'iso2' => $city->country_code,
                'lat' => $city->lat,
                'lng' => $city->lng,
            ]);

        $countries = Countries::matching($term)->take(2)
            ->map(fn (array $country): array => [
                'type' => 'country',
                'id' => null,
                'name' => $country['name'],
                'sub' => 'País',
                'iso2' => $country['iso2'],
                'lat' => $country['lat'],
                'lng' => $country['lng'],
            ]);

        return response()->json(['results' => $cities->concat($countries)->values()]);
    }
}
