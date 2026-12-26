<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFanRequest;
use App\Mail\WelcomeFan;
use App\Models\Fan;
use App\Support\Attribution;
use App\Support\Countries;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class FanController extends Controller
{
    /**
     * Join the list. The same email again just moves the fan to the newly chosen place.
     */
    public function store(StoreFanRequest $request): JsonResponse
    {
        $city = $request->city();
        $country = $city ? Countries::find($city->country_code) : Countries::find($request->string('country_code')->toString());

        $fan = Fan::firstOrNew(['email' => Str::lower(trim($request->string('email')->toString()))]);
        $isNew = ! $fan->exists;

        $fan->fill([
            'city_id' => $city?->id,
            'city_name' => $city?->name,
            'country_code' => $country['iso2'],
            'lat' => $city->lat ?? $country['lat'],
            'lng' => $city->lng ?? $country['lng'],
            'consent_data_at' => now(),
            'consent_news_at' => now(),   // one checkbox: data, news, early access and the recetario
        ]);
        if ($isNew) {
            $fan->fill(Attribution::get($request));
        }
        $fan->save();

        if ($isNew) {
            Mail::to($fan->email)->queue(new WelcomeFan($fan));
        }

        // the audio pop-up that follows belongs to this fan
        $request->session()->put('fan_id', $fan->id);

        return response()->json([
            'place' => ['name' => $fan->city_name ?? $fan->countryName(), 'country' => $fan->countryName()],
        ], $isNew ? 201 : 200);
    }
}
