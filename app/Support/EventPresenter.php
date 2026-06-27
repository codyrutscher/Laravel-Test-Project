<?php

namespace App\Support;

use App\Models\Event;

/**
 * Turns an Event into the shape the frontend and emails consume: resolved
 * address, local images, and timezone-aware date/time strings.
 *
 * Timezone decision: events are global and stored in UTC. We present each
 * event in its venue's local timezone (resolved from the coordinates) since
 * that's what an attendee physically at the event cares about, and we include
 * the UTC ISO string so the client can re-render in the viewer's timezone if
 * it prefers.
 */
class EventPresenter
{
    public function __construct(private Event $event) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $location = $this->event->location();
        $startsAt = $this->event->startsAt();
        $endsAt = $this->event->endsAt();
        $timezone = $location['timezone'] ?? 'UTC';

        return [
            'id' => $this->event->id,
            'title' => $this->event->title(),
            'description' => $this->event->description(),
            'type' => $this->event->type,
            'status' => $this->event->status,
            'images' => $this->event->images(),
            'latitude' => $this->event->latitude,
            'longitude' => $this->event->longitude,
            'location' => $location,
            'venue' => $this->event->payload['venue']['name'] ?? null,
            'price' => $this->event->payload['pricing']['min_price'] ?? null,
            'currency' => $this->event->payload['pricing']['currency'] ?? 'USD',
            'starts_at_utc' => $startsAt?->toIso8601String(),
            'ends_at_utc' => $endsAt?->toIso8601String(),
            'timezone' => $timezone,
            'starts_at_local' => $startsAt?->setTimezone($timezone)->format('D, M j, Y · g:i A'),
            'starts_at_local_short' => $startsAt?->setTimezone($timezone)->format('M j, Y'),
            'timezone_abbr' => $startsAt?->setTimezone($timezone)->format('T'),
        ];
    }

    /** Human-readable local date/time, for emails. */
    public function localDateTime(): string
    {
        $startsAt = $this->event->startsAt();
        if ($startsAt === null) {
            return 'Date to be announced';
        }

        $timezone = $this->event->location()['timezone'] ?? 'UTC';

        return $startsAt->setTimezone($timezone)->format('l, F j, Y \a\t g:i A T');
    }

    public function locationLabel(): string
    {
        return $this->event->location()['label'] ?? 'Location to be announced';
    }
}
