<?php

namespace App\Models;

use App\Enums\VoiceMessageStatus;
use Database\Factories\VoiceMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A fan's audio («¿Tienes la cura para el desamor?»). Stored privately; plays publicly only once approved.
 */
#[Fillable(['fan_id', 'path', 'mime', 'size', 'duration', 'status', 'voice_release_at', 'plays', 'reviewed_by', 'reviewed_at', 'used_in_show_at'])]
class VoiceMessage extends Model
{
    /** @use HasFactory<VoiceMessageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => VoiceMessageStatus::class,
            'duration' => 'float',
            'size' => 'integer',
            'plays' => 'integer',
            'voice_release_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'used_in_show_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (VoiceMessage $voice) => Storage::disk('local')->delete($voice->path));
    }

    /**
     * @return BelongsTo<Fan, $this>
     */
    public function fan(): BelongsTo
    {
        return $this->belongsTo(Fan::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * @param  Builder<VoiceMessage>  $query
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', VoiceMessageStatus::Approved);
    }

    public function review(VoiceMessageStatus $status, ?User $by): void
    {
        $this->update(['status' => $status, 'reviewed_by' => $by?->id, 'reviewed_at' => now()]);
    }

    public function isUsedInShow(): bool
    {
        return $this->used_in_show_at !== null;
    }

    public function isApproved(): bool
    {
        return $this->status === VoiceMessageStatus::Approved;
    }
}
