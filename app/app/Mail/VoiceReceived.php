<?php

namespace App\Mail;

use App\Models\Setting;
use App\Models\VoiceMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent when a fan's audio arrives (proforma: «un correo de confirmación al enviar un audio»).
 */
class VoiceReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public VoiceMessage $voiceMessage) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Recibimos tu audio · DIEM V',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.voice-received',
            text: 'mail.voice-received-text',
            with: [
                'days' => max(0, (int) floor(now()->diffInDays(Setting::countdownEndsAt(), false))),
                'unsubscribeUrl' => $this->voiceMessage->fan->unsubscribeUrl(),
            ],
        );
    }
}
