<?php

namespace App\Models;

use App\Support\Countries;
use Database\Factories\CityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A city from GeoNames (cities15000), for the «¿A dónde llevamos esto?» search.
 */
#[Fillable(['geonames_id', 'name', 'country_code', 'admin1', 'lat', 'lng', 'population', 'search'])]
class City extends Model
{
    /** @use HasFactory<CityFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'population' => 'integer',
        ];
    }

    /**
     * @return HasMany<Fan, $this>
     */
    public function fans(): HasMany
    {
        return $this->hasMany(Fan::class);
    }

    /**
     * The city as the page's map takes it, from the search or from the list of cities that have joined.
     *
     * @return array{type: string, id: int, name: string, sub: string, iso2: string, lat: float, lng: float}
     */
    public function toPlace(): array
    {
        return [
            'type' => 'city',
            'id' => $this->id,
            'name' => $this->name,
            'sub' => $this->countryName(),
            'iso2' => $this->country_code,
            'lat' => $this->lat,
            'lng' => $this->lng,
        ];
    }

    /**
     * Lowercase, no accents, single spaces: how names are stored in `search` and how queries are matched.
     */
    public static function fold(string $text): string
    {
        return Str::of($text)->ascii()->lower()->squish()->toString();
    }

    /**
     * Cities whose name (or another spelling of it) contains the query; names that start with it first, then the biggest.
     *
     * @param  Builder<City>  $query
     */
    public function scopeMatching(Builder $query, string $term): void
    {
        $folded = self::fold($term);
        $escaped = addcslashes($folded, '%_\\');

        $query->where('search', 'like', "%{$escaped}%")
            ->orderByRaw('CASE WHEN search LIKE ? THEN 0 ELSE 1 END', ["{$escaped}%"])
            ->orderByDesc('population');
    }

    public function countryName(): string
    {
        return Countries::name($this->country_code);
    }
}
