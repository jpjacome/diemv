<?php

namespace App\Mail;

use App\Models\Fan;
use App\Models\Mailing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * One copy of a community email («la canción salió», the recetario…) for one fan, with their own unsubscribe link.
 */
class CommunityMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Mailing $mailing, public Fan $fan) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailing->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.community',
            text: 'mail.community-text',
            with: ['unsubscribeUrl' => $this->fan->unsubscribeUrl()],
        );
    }

    /**
     * The recetario (or whatever the team attached), from the private disk.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        if (! $this->mailing->attachment_path) {
            return [];
        }

        return [
            Attachment::fromStorageDisk('local', $this->mailing->attachment_path)
                ->as('DIEM V · '.basename($this->mailing->attachment_path)),
        ];
    }
}
