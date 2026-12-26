<?php

namespace App\Support;

use App\Models\City;
use Illuminate\Support\Collection;

/**
 * Country names in Spanish and their centres, from the globe's own data (resources/data/countries.json),
 * so the admin, the search and the globe all say «Estados Unidos», not «United States».
 */
class Countries
{
    /** @var array<string, array{iso2: string, name: string, lat: float, lng: float}>|null */
    private static ?array $all = null;

    /**
     * @return array<string, array{iso2: string, name: string, lat: float, lng: float}>
     */
    public static function all(): array
    {
        return self::$all ??= collect(json_decode(file_get_contents(resource_path('data/countries.json')), true))
            ->keyBy('iso2')
            ->all();
    }

    public static function exists(?string $iso2): bool
    {
        return $iso2 !== null && isset(self::all()[strtoupper($iso2)]);
    }

    public static function name(?string $iso2): string
    {
        return self::all()[strtoupper((string) $iso2)]['name'] ?? (string) $iso2;
    }

    /**
     * @return array{iso2: string, name: string, lat: float, lng: float}|null
     */
    public static function find(?string $iso2): ?array
    {
        return self::all()[strtoupper((string) $iso2)] ?? null;
    }

    /**
     * Countries whose Spanish name contains the query (accents ignored).
     *
     * @return Collection<int, array{iso2: string, name: string, lat: float, lng: float}>
     */
    public static function matching(string $term): Collection
    {
        $folded = City::fold($term);

        return collect(self::all())
            ->filter(fn (array $country): bool => str_contains(City::fold($country['name']), $folded))
            ->sortBy(fn (array $country): int => str_starts_with(City::fold($country['name']), $folded) ? 0 : 1)
            ->values();
    }

    /**
     * iso2 => name, sorted by name, for select fields.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::all())->mapWithKeys(fn (array $c): array => [$c['iso2'] => $c['name']])->sort()->all();
    }
}
