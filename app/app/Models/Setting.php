<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Key/value settings editable from the admin («Ajustes»). Values are JSON-encoded and cached.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    private const CACHE_KEY = 'settings.all';

    /** The show's time zone: dates are entered and shown in Quito time. */
    public const TIMEZONE = 'America/Guayaquil';

    /**
     * Defaults used until DIEM V saves its own values.
     *
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        // «150 días. Una ciudad. Un show.» counts down to this. Placeholder: 150 days from 2026-12-15.
        'countdown_ends_at' => '2027-05-15 00:00:00',
        // the public city ranking «¿A dónde nos vamos?»: off at launch (team, 2026-12-10)
        'ranking_visible' => false,
        // where the page opens: «inicio» (the world: the countdown line, the globe, «¿A dónde llevamos esto?») or
        // «mensajes» (straight to «¿Tienes la cura para el desamor?»), for when an episode asks for the cure
        // (team, meeting 2026-12-16)
        'start_on' => 'inicio',
        // links: each one shows on the page only once it's filled in
        'spotify_url' => '',
        'youtube_url' => '',
        'instagram_url' => '',
        'tiktok_url' => '',
        // «Tickets»: a button to an external ticketing site, hidden while empty (we don't sell tickets)
        'tickets_url' => '',
        'tickets_label' => 'Entradas',
        // the song made with the fans' voices: when it's out, the page says so
        'song_released' => false,
        'song_url' => '',
        // «DIEM V Beats»: the 6 letters or digits that open the list (one password for everyone); empty = it stays closed
        'beats_password' => '',
        // «Bottega»: the WhatsApp that gets the orders, with its country code; empty = no «Compra ya» button
        'whatsapp_number' => '',
        // where people write for their data (privacy page) and the address replies go to
        'contact_email' => '',
        // the image link previews show (public disk); empty = the default og.png
        'share_image_path' => '',
        // the page's texts (see SiteCopy); empty = the defaults
        'texts' => [],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());

        return $stored[$key] ?? $default ?? self::DEFAULTS[$key] ?? null;
    }

    /**
     * All settings, defaults filled in.
     *
     * @return array<string, mixed>
     */
    public static function values(): array
    {
        return collect(self::DEFAULTS)->map(fn ($default, $key) => static::get($key))->all();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /**
     * The social links that are filled in, in the page's order: network => URL.
     *
     * @return array<string, string>
     */
    public static function socials(): array
    {
        return collect(['spotify', 'youtube', 'instagram', 'tiktok'])
            ->mapWithKeys(fn (string $network): array => [$network => (string) static::get("{$network}_url")])
            ->filter()
            ->all();
    }

    /**
     * The Bottega's WhatsApp as wa.me wants it: digits only, with the country code (a local 09… number is Ecuador's).
     */
    public static function whatsappNumber(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) static::get('whatsapp_number'));

        if (preg_match('/^0\d{9}$/', $digits)) {
            $digits = '593'.substr($digits, 1);
        }

        return $digits !== '' ? $digits : null;
    }

    /**
     * When the countdown ends, in Quito time.
     */
    public static function countdownEndsAt(): Carbon
    {
        return Carbon::parse(static::get('countdown_ends_at'), self::TIMEZONE);
    }
}
