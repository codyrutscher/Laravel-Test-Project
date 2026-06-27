<?php

namespace App\Mail;

use App\Models\Attendee;
use App\Support\EventPresenter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AttendeeConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Attendee $attendee) {}

    public function envelope(): Envelope
    {
        $event = $this->attendee->event;

        return new Envelope(
            subject: "You're on the list: {$event->title()}",
        );
    }

    public function content(): Content
    {
        $event = $this->attendee->event;

        return new Content(
            markdown: 'mail.attendee-confirmation',
            with: [
                'attendee' => $this->attendee,
                'event' => $event,
                'presenter' => new EventPresenter($event),
            ],
        );
    }
}
