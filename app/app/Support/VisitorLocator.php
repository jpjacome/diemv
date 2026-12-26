<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Where the visitor is, for «Estás en Quito, Ecuador», the globe's starting point and «¿Estás en Quito? Ponme ahí».
 * Resolved by the server, so the browser never calls a location service itself. For now the server asks GeoJS
 * (cached a day per address); swap in a local database (DB-IP Lite / GeoLite2) before launch to keep the IP in-house.
 */
class VisitorLocator
{
    /**
     * @return array{iso2: string, city: string|null, lat: float|null, lng: float|null}|null
     */
    public function locate(Request $request): ?array
    {
        // behind Cloudflare the country comes for free
        $cfCountry = strtoupper((string) $request->header('CF-IPCountry'));
        $ip = (string) $request->ip();

        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return Countries::exists($cfCountry) ? ['iso2' => $cfCountry, 'city' => null, 'lat' => null, 'lng' => null] : null;
        }

        return Cache::remember('visitor.'.hash('sha256', $ip), now()->addDay(), function () use ($ip): ?array {
            try {
                $geo = Http::timeout(2)->acceptJson()->get("https://get.geojs.io/v1/ip/geo/{$ip}.json")->json();
            } catch (Throwable) {
                return null;
            }

            if (! is_array($geo) || ! Countries::exists($geo['country_code'] ?? null)) {
                return null;
            }

            return [
                'iso2' => strtoupper($geo['country_code']),
                'city' => ($geo['city'] ?? '') !== '' ? $geo['city'] : null,
                'lat' => isset($geo['latitude']) ? (float) $geo['latitude'] : null,
                'lng' => isset($geo['longitude']) ? (float) $geo['longitude'] : null,
            ];
        });
    }
}
