<?php

namespace App\Models;

use App\Mail\CommunityMail;
use Database\Factories\MailingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Mail;

/**
 * An email to the whole community («la canción salió», the recetario…). Sent once, to everyone who said yes to news.
 */
#[Fillable(['subject', 'heading', 'body', 'button_label', 'button_url', 'attachment_path', 'sent_at', 'recipients', 'sent_by'])]
class Mailing extends Model
{
    /** @use HasFactory<MailingFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'recipients' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function isSent(): bool
    {
        return $this->sent_at !== null;
    }

    /**
     * Who gets community emails: everyone who accepted news.
     *
     * @return Builder<Fan>
     */
    public static function audience(): Builder
    {
        return Fan::query()->whereNotNull('consent_news_at');
    }

    /**
     * Queue one copy per person who accepted news and mark it sent. Once only.
     *
     * @return int how many it went to
     */
    public function send(User $by): int
    {
        abort_if($this->isSent(), 409, 'Este correo ya se envió.');

        $count = 0;
        static::audience()->select(['id', 'email'])->chunkById(500, function ($fans) use (&$count): void {
            foreach ($fans as $fan) {
                Mail::to($fan->email)->queue(new CommunityMail($this, $fan));
                $count++;
            }
        });

        $this->update(['sent_at' => now(), 'recipients' => $count, 'sent_by' => $by->id]);

        return $count;
    }

    /**
     * The body's paragraphs, for the email (blank lines separate them).
     *
     * @return array<int, string>
     */
    public function paragraphs(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $this->body) ?: [])));
    }
}
