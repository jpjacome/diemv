<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Where a visitor came from (TikTok, Instagram, a direct link…), remembered from their first page view so the
 * sign-up and the stats can say which reality post brought them.
 */
class Attribution
{
    private const SESSION_KEY = 'attribution';

    /**
     * Remember the landing's referrer and UTM tags, once per session.
     */
    public static function capture(Request $request): void
    {
        if ($request->session()->has(self::SESSION_KEY)) {
            return;
        }

        $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        $ownHost = $request->getHost();

        $request->session()->put(self::SESSION_KEY, [
            'referrer_host' => $referrer && $referrer !== $ownHost ? mb_substr(preg_replace('/^www\./', '', $referrer), 0, 255) : null,
            'utm_source' => self::tag($request, 'utm_source'),
            'utm_medium' => self::tag($request, 'utm_medium'),
            'utm_campaign' => self::tag($request, 'utm_campaign'),
        ]);
    }

    /**
     * @return array{referrer_host: string|null, utm_source: string|null, utm_medium: string|null, utm_campaign: string|null}
     */
    public static function get(Request $request): array
    {
        return $request->session()->get(self::SESSION_KEY, [
            'referrer_host' => null, 'utm_source' => null, 'utm_medium' => null, 'utm_campaign' => null,
        ]);
    }

    public static function sessionHash(Request $request): string
    {
        return hash('sha256', $request->session()->getId());
    }

    private static function tag(Request $request, string $name): ?string
    {
        $value = trim((string) $request->query($name));

        return $value !== '' ? mb_substr(mb_strtolower($value), 0, 100) : null;
    }
}
