<?php

namespace App\Models;

use Database\Factories\SponsorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * «Auspiciantes»: the brand on the billboard in the messages scene, with its own cat.
 */
#[Fillable(['name', 'logo_path', 'cat_path', 'url', 'starts_at', 'ends_at', 'is_active'])]
class Sponsor extends Model
{
    /** @use HasFactory<SponsorFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Sponsor $sponsor) => Storage::disk('public')->delete(array_filter([$sponsor->logo_path, $sponsor->cat_path])));
    }

    /**
     * @return HasMany<SiteEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(SiteEvent::class);
    }

    /**
     * Switched on, and today is within its dates (either may be empty).
     *
     * @param  Builder<Sponsor>  $query
     */
    public function scopeRunning(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    /**
     * The one on the billboard now: the most recently started of the running ones.
     */
    public static function current(): ?self
    {
        return static::query()->running()->latest('starts_at')->latest('id')->first();
    }

    public function logoUrl(): string
    {
        return Storage::disk('public')->url($this->logo_path);
    }

    public function catUrl(): ?string
    {
        return $this->cat_path ? Storage::disk('public')->url($this->cat_path) : null;
    }
}
