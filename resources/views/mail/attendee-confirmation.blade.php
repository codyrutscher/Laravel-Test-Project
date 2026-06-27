<x-mail::message>
# You're on the list 🎉

Hi {{ $attendee->name }},

You're confirmed for **{{ $event->title() }}**. We can't wait to see you there.

<x-mail::panel>
**When:** {{ $presenter->localDateTime() }}
**Where:** {{ $presenter->locationLabel() }}@if($presenter->toArray()['venue']) ({{ $presenter->toArray()['venue'] }})@endif
</x-mail::panel>

{{ $event->description() }}

<x-mail::button :url="url('/events/'.$event->id)">
View event details
</x-mail::button>

We'll send you a reminder as the date approaches.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
