<?php

namespace App\Mail;

use App\Models\Fan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent the day someone joins («gracias por ser parte de esto», team, 2026-12-10).
 */
class WelcomeFan extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Fan $fan) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Gracias por ser parte de esto · DIEM V',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.welcome-fan',
            text: 'mail.welcome-fan-text',
            with: [
                'place' => $this->fan->city_name ?? $this->fan->countryName(),
                'unsubscribeUrl' => $this->fan->unsubscribeUrl(),
            ],
        );
    }
}
