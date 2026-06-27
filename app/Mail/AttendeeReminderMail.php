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

class AttendeeReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  string  $window  Either "3-day" or "24-hour".
     */
    public function __construct(public Attendee $attendee, public string $window) {}

    public function envelope(): Envelope
    {
        $event = $this->attendee->event;
        $lead = $this->window === '24-hour' ? 'Tomorrow' : 'In 3 days';

        return new Envelope(
            subject: "{$lead}: {$event->title()}",
        );
    }

    public function content(): Content
    {
        $event = $this->attendee->event;

        return new Content(
            markdown: 'mail.attendee-reminder',
            with: [
                'attendee' => $this->attendee,
                'event' => $event,
                'presenter' => new EventPresenter($event),
                'window' => $this->window,
            ],
        );
    }
}
