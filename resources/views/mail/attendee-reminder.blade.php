<x-mail::message>
@if($window === '24-hour')
# See you tomorrow! ⏰
@else
# Only 3 days to go 📅
@endif

Hi {{ $attendee->name }},

This is a friendly reminder that **{{ $event->title() }}** is coming up
@if($window === '24-hour') in about 24 hours @else in 3 days @endif.

<x-mail::panel>
**When:** {{ $presenter->localDateTime() }}
**Where:** {{ $presenter->locationLabel() }}@if($presenter->toArray()['venue']) ({{ $presenter->toArray()['venue'] }})@endif
</x-mail::panel>

<x-mail::button :url="url('/events/'.$event->id)">
View event details
</x-mail::button>

See you soon,<br>
{{ config('app.name') }}
</x-mail::message>
