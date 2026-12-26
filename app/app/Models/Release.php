<?php

namespace App\Models;

use App\Enums\ReleaseType;
use Database\Factories\ReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * A track: its mp3, which of the brick's three holes it plays from (`type`), and its links out.
 */
#[Fillable(['type', 'title', 'audio_path', 'show_title', 'cover_path', 'spotify_url', 'youtube_url', 'released_on', 'is_published', 'sort'])]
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
            'show_title' => 'boolean',
            'is_published' => 'boolean',
            'sort' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // a replaced mp3 doesn't stay behind
        static::updated(function (Release $release): void {
            $old = $release->getOriginal('audio_path');
            if ($old && $release->wasChanged('audio_path')) {
                Storage::disk('local')->delete($old);
            }
        });
        static::deleted(function (Release $release): void {
            Storage::disk('public')->delete(array_filter([$release->cover_path]));
            Storage::disk('local')->delete(array_filter([$release->audio_path]));
        });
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
     * What the player at the bottom plays: Released, then Upcoming. Never the beats, which live behind their password.
     *
     * @return Collection<int, Release>
     */
    public static function playlist(): Collection
    {
        return static::query()->forPage()->whereNotNull('audio_path')
            ->whereIn('type', [ReleaseType::Released, ReleaseType::Upcoming])
            ->get()
            ->sortBy(fn (Release $release): int => $release->isUpcoming() ? 1 : 0)
            ->values();
    }

    public function isUpcoming(): bool
    {
        return $this->type === ReleaseType::Upcoming;
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    /**
     * Where the page plays it from (TrackFileController), or null while it has no mp3.
     */
    public function audioUrl(): ?string
    {
        return $this->audio_path ? route('tracks.play', $this) : null;
    }

    /**
     * What the page may call it: an upcoming track keeps its name to itself until the team reveals it.
     */
    public function publicTitle(): string
    {
        return $this->isUpcoming() && ! $this->show_title ? $this->type->getLabel() : $this->title;
    }

    /**
     * What the page's player needs to know about a track.
     *
     * @return array{id: int, shelf: string, title: string, meta: string, url: string, cover: string|null, spotify: string|null, youtube: string|null}
     */
    public function toPlayer(): array
    {
        $revealed = ! $this->isUpcoming() || $this->show_title;

        return [
            'id' => $this->id,
            'shelf' => $this->type->value,
            'title' => $this->publicTitle(),
            'meta' => $revealed && $this->isUpcoming() ? $this->type->getLabel() : 'DIEM V',
            'url' => $this->audioUrl(),
            'cover' => $revealed ? $this->coverUrl() : null,
            'spotify' => $revealed ? $this->spotify_url : null,
            'youtube' => $revealed ? $this->youtube_url : null,
        ];
    }
}
