<?php

namespace App\Models;

use App\Support\Countries;
use Database\Factories\FanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * Someone who left their email: the community DIEM V owns, city by city.
 */
#[Fillable([
    'email', 'city_id', 'city_name', 'country_code', 'lat', 'lng',
    'consent_data_at', 'consent_news_at', 'referrer_host', 'utm_source', 'utm_medium', 'utm_campaign',
])]
class Fan extends Model
{
    /** @use HasFactory<FanFactory> */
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
            'consent_data_at' => 'datetime',
            'consent_news_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // deleting a fan (e.g. at their request) also removes their audio files, not just the rows
        static::deleting(function (Fan $fan): void {
            $fan->voiceMessages()->each(fn (VoiceMessage $voice) => Storage::disk('local')->delete($voice->path));
        });
    }

    /**
     * @return BelongsTo<City, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * @return HasMany<VoiceMessage, $this>
     */
    public function voiceMessages(): HasMany
    {
        return $this->hasMany(VoiceMessage::class);
    }

    public function countryName(): string
    {
        return Countries::name($this->country_code);
    }

    /**
     * «Quito, Ecuador», or just the country when no city was chosen.
     */
    public function placeLabel(): string
    {
        return $this->city_name ? "{$this->city_name}, {$this->countryName()}" : $this->countryName();
    }

    /**
     * «No quiero recibir más correos»: a signed link, so nobody can unsubscribe someone else.
     */
    public function unsubscribeUrl(): string
    {
        // a test email from the admin has no fan behind it
        return $this->exists ? URL::signedRoute('fans.unsubscribe', $this) : route('home');
    }

    /**
     * Where they came from: the campaign source, else the referring site, else «Directo».
     */
    public function origin(): string
    {
        return $this->utm_source ?: ($this->referrer_host ?: 'Directo');
    }

    /**
     * Only the countries someone has signed up from, by name: for the admin's filters.
     *
     * @return array<string, string>
     */
    public static function countryOptions(): array
    {
        return static::query()->distinct()->pluck('country_code')
            ->mapWithKeys(fn (string $iso2): array => [$iso2 => Countries::name($iso2)])
            ->sort()
            ->all();
    }
}
