<?php

namespace App\Support;

use App\Models\City;
use App\Models\Fan;
use App\Models\VoiceMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * The numbers the public page shows: people per country for the globe, a country's detail panel, and the city
 * ranking. Counts only, never who. Cached for a minute so a TikTok spike doesn't hit the database on every visit.
 */
class WorldStats
{
    private const TTL = 60;

    /**
     * @return array{visits: array<string, int>, total: int, countries: int, cities: list<array{type: string, id: int, name: string, sub: string, iso2: string, lat: float, lng: float}>}
     */
    public function summary(): array
    {
        return Cache::remember('world.summary.v2', self::TTL, function (): array {
            $visits = Fan::query()
                ->selectRaw('country_code, count(*) as total')
                ->groupBy('country_code')
                ->pluck('total', 'country_code')
                ->map(fn ($total): int => (int) $total)
                ->all();

            // «Ciudades que se han unido»: the newest first, with no times (meeting 2026-12-21); whole places, so
            // the page can pick one as if it came from the search (JPJ 2026-12-26)
            $latest = Fan::query()->whereNotNull('city_id')
                ->selectRaw('city_id, max(created_at) as joined_at')
                ->groupBy('city_id')
                ->orderByDesc('joined_at')
                ->limit(24)
                ->pluck('city_id');
            $byId = City::query()->findMany($latest)->keyBy('id');
            $cities = $latest->map(fn (int $id): ?City => $byId->get($id))->filter()
                ->map(fn (City $city): array => $city->toPlace())
                ->values()
                ->all();

            return [
                'visits' => $visits,
                'total' => array_sum($visits),
                'countries' => count($visits),
                'cities' => $cities,
            ];
        });
    }

    /**
     * One country's panel: people, audios, top cities, rank, the last 14 days.
     *
     * @return array{visits: int, audios: int, cities: list<array{name: string, visits: int}>, cityCount: int, rank: int|null, days: list<int>, lastMinutes: int|null}
     */
    public function country(string $iso2): array
    {
        $iso2 = strtoupper($iso2);

        return Cache::remember("world.country.{$iso2}", self::TTL, function () use ($iso2): array {
            $fans = Fan::query()->where('country_code', $iso2);
            $visits = (clone $fans)->count();

            $cities = (clone $fans)->whereNotNull('city_name')
                ->selectRaw('city_name, count(*) as total')
                ->groupBy('city_name')
                ->orderByDesc('total')
                ->get();

            $since = now()->startOfDay()->subDays(13);
            $perDay = (clone $fans)->where('created_at', '>=', $since)->get(['created_at'])
                ->countBy(fn (Fan $fan): string => $fan->created_at->toDateString());
            $days = collect(range(0, 13))
                ->map(fn (int $i): int => $perDay[$since->copy()->addDays($i)->toDateString()] ?? 0)
                ->all();

            $last = (clone $fans)->max('created_at');
            $visitsByCountry = $this->summary()['visits'];
            arsort($visitsByCountry);
            $rank = array_search($iso2, array_keys($visitsByCountry), true);

            return [
                'visits' => $visits,
                'audios' => VoiceMessage::query()->whereHas('fan', fn ($q) => $q->where('country_code', $iso2))->count(),
                'cities' => $cities->take(6)->map(fn ($c): array => ['name' => $c->city_name, 'visits' => (int) $c->total])->values()->all(),
                'cityCount' => $cities->count(),
                'rank' => $rank === false ? null : $rank + 1,
                'days' => $days,
                'lastMinutes' => $last ? max(1, (int) Carbon::parse($last)->diffInMinutes(now(), true)) : null,
            ];
        });
    }

    /**
     * «¿A dónde nos vamos?»: the cities with the most people.
     *
     * @return Collection<int, array{name: string, country: string, visits: int}>
     */
    public function topCities(int $limit = 5): Collection
    {
        return Fan::query()->whereNotNull('city_name')
            ->selectRaw('city_name, country_code, count(*) as total')
            ->groupBy('city_name', 'country_code')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => ['name' => $row->city_name, 'country' => Countries::name($row->country_code), 'visits' => (int) $row->total]);
    }

    public function cityCount(): int
    {
        return Fan::query()->whereNotNull('city_name')->distinct()->count('city_name');
    }
}
