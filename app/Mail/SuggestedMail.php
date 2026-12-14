<?php

namespace App\Mail;

use App\Models\AppointmentRequest;
use App\Models\SlotProposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SuggestedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly AppointmentRequest $appointmentRequest,
        public readonly SlotProposal $proposal,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('booking.mail.suggested_subject', ['ref' => $this->appointmentRequest->ref_no], $this->appointmentRequest->locale),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.suggested',
        );
    }
}
