<?php

namespace App\Mail;

use App\Models\AppointmentRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class ActiveRefsMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, AppointmentRequest>  $requests
     */
    public function __construct(
        public readonly Collection $requests,
        public readonly string $mailLocale = 'hi',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('booking.mail.ref_list_subject', [], $this->mailLocale),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.active-refs',
        );
    }
}
