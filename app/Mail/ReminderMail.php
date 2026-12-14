<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Appointment $appointment,
        public readonly string $reminderType = '1d',
    ) {}

    public function envelope(): Envelope
    {
        $request = $this->appointment->appointmentRequest;
        $key = $this->reminderType === '2h' ? 'booking.mail.reminder_2h_subject' : 'booking.mail.reminder_1d_subject';

        return new Envelope(
            subject: __($key, ['ref' => $request->ref_no], $request->locale),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.reminder',
        );
    }
}
