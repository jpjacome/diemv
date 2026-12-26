<?php

namespace App\Models;

use App\Enums\ReleaseType;
use Database\Factories\ReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A single or an EP in the music section, with its links out.
 */
#[Fillable(['type', 'title', 'cover_path', 'spotify_url', 'youtube_url', 'released_on', 'is_published', 'sort'])]
class Release extends Model
{
    /** @use HasFactory<ReleaseFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ReleaseType::class,
            'released_on' => 'date',
            'is_published' => 'boolean',
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Release $release) => $release->cover_path && Storage::disk('public')->delete($release->cover_path));
    }

    /**
     * Published, in the team's order.
     *
     * @param  Builder<Release>  $query
     */
    public function scopeForPage(Builder $query): void
    {
        $query->where('is_published', true)->orderBy('sort')->orderByDesc('released_on');
    }

    /**
     * Not out yet: no date, or a date still to come.
     */
    public function isUpcoming(): bool
    {
        return $this->released_on === null || $this->released_on->isFuture();
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    /**
     * The Spotify player for the link (a track, album, playlist or artist), or null when the link is something else,
     * like a search.
     */
    public function spotifyEmbedUrl(): ?string
    {
        if (! $this->spotify_url || ! preg_match('~^https?://open\.spotify\.com/(?:intl-[a-z-]+/)?(track|album|playlist|artist|episode|show)/([A-Za-z0-9]+)~', $this->spotify_url, $match)) {
            return null;
        }

        return "https://open.spotify.com/embed/{$match[1]}/{$match[2]}";
    }

    /**
     * The YouTube player for the link (a video, a short or a playlist), without YouTube's tracking cookies,
     * or null when the link is something else, like a search or a channel.
     */
    public function youtubeEmbedUrl(): ?string
    {
        $url = (string) $this->youtube_url;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        if ($host === 'youtu.be') {
            $video = trim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com'], true)) {
            $video = preg_match('~^/(?:shorts|embed|live)/([\w-]+)~', $path, $match) ? $match[1] : ($path === '/watch' ? ($query['v'] ?? null) : null);

            if (! $video && $path === '/playlist' && is_string($query['list'] ?? null) && preg_match('~^[\w-]+$~', $query['list'])) {
                return 'https://www.youtube-nocookie.com/embed/videoseries?list='.$query['list'];
            }
        } else {
            return null;
        }

        return is_string($video) && preg_match('~^[\w-]{6,}$~', $video) ? "https://www.youtube-nocookie.com/embed/{$video}" : null;
    }
}
