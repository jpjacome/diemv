<?php

namespace App\Mail;

use App\Models\VoiceMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * «Si la usamos, te avisamos por correo»: sent when the team marks an audio as used in the show.
 */
class VoiceUsedInShow extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public VoiceMessage $voiceMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tu voz está en el show · DIEM V',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.voice-used',
            text: 'mail.voice-used-text',
            with: ['unsubscribeUrl' => $this->voiceMessage->fan->unsubscribeUrl()],
        );
    }
}
