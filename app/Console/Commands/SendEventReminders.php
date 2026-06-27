<?php

namespace App\Console\Commands;

use App\Mail\AttendeeReminderMail;
use App\Models\Attendee;
use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Email attendees 3 days and 24 hours before their event starts.';

    public function handle(): int
    {
        $now = CarbonImmutable::now();

        $sent = 0;
        $sent += $this->dispatchWindow(
            '3-day',
            $now->addDays(3)->subHours(12),
            $now->addDays(3)->addHours(12),
            'reminder_3d_sent_at',
        );
        $sent += $this->dispatchWindow(
            '24-hour',
            $now->addDay()->subHours(6),
            $now->addDay()->addHours(6),
            'reminder_24h_sent_at',
        );

        $this->info("Queued {$sent} reminder email(s).");

        return self::SUCCESS;
    }

    /**
     * Find attendees whose event start falls inside the window and who haven't
     * yet received this reminder, then queue the email and stamp the column.
     *
     * `created_time` is the event start as a Unix timestamp (UTC), so we match
     * against epoch seconds.
     */
    private function dispatchWindow(string $window, CarbonImmutable $from, CarbonImmutable $to, string $column): int
    {
        $eventIds = Event::query()
            ->whereBetween('created_time', [$from->timestamp, $to->timestamp])
            ->pluck('id');

        if ($eventIds->isEmpty()) {
            return 0;
        }

        $count = 0;

        Attendee::query()
            ->whereIn('event_id', $eventIds)
            ->whereNull($column)
            ->with('event')
            ->chunkById(500, function ($attendees) use ($window, $column, &$count) {
                foreach ($attendees as $attendee) {
                    Mail::to($attendee->email)->send(new AttendeeReminderMail($attendee, $window));
                    $attendee->forceFill([$column => now()])->save();
                    $count++;
                }
            });

        return $count;
    }
}
