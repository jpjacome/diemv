<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing that happened on the public page: a visit, a play, a share, a click out, the sponsor seen or clicked.
 * Our own stats, no trackers.
 */
#[Fillable(['type', 'subject', 'voice_message_id', 'sponsor_id', 'session_hash', 'referrer_host', 'utm_source', 'created_at'])]
class SiteEvent extends Model
{
    public const VISIT = 'visit';

    public const PLAY = 'play';

    public const SHARE = 'share';

    /** A click out to Spotify, YouTube, a social network or the tickets; `subject` says which. */
    public const CLICK = 'click';

    public const SPONSOR_VIEW = 'sponsor_view';

    public const SPONSOR_CLICK = 'sponsor_click';

    /**
     * Where a click can go, with the admin's names.
     *
     * @var array<string, string>
     */
    public const CLICK_SUBJECTS = [
        'spotify' => 'Spotify',
        'youtube' => 'YouTube',
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'tickets' => 'Entradas',
        'song' => 'La canción',
    ];

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<VoiceMessage, $this>
     */
    public function voiceMessage(): BelongsTo
    {
        return $this->belongsTo(VoiceMessage::class);
    }

    /**
     * @return BelongsTo<Sponsor, $this>
     */
    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }
}
