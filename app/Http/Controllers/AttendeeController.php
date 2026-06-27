<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendeeRequest;
use App\Mail\AttendeeConfirmationMail;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class AttendeeController extends Controller
{
    /**
     * Register interest/attendance for an event and email a confirmation.
     */
    public function store(StoreAttendeeRequest $request, Event $event): RedirectResponse
    {
        $existing = $event->attendees()->where('email', $request->email)->first();

        if ($existing !== null) {
            return back()->with('info', "You're already registered for this event.");
        }

        $attendee = $event->attendees()->create($request->validated());

        // Queued mailable — confirms the registration without blocking the request.
        Mail::to($attendee->email)->send(new AttendeeConfirmationMail($attendee));

        return back()->with('success', "You're on the list! Check your inbox for confirmation.");
    }

    public function destroy(Event $event, Attendee $attendee): RedirectResponse
    {
        abort_unless($attendee->event_id === $event->id, 404);

        $attendee->delete();

        return back()->with('info', 'You have been removed from the attendee list.');
    }
}
