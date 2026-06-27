<?php

use App\Mail\AttendeeConfirmationMail;
use App\Mail\AttendeeReminderMail;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('registers an attendee and sends a confirmation email', function () {
    Mail::fake();

    $event = Event::factory()->for(User::factory())->create();

    $this->post(route('events.attendees.store', $event), [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
    ])->assertRedirect();

    expect($event->attendees()->count())->toBe(1);

    Mail::assertQueued(AttendeeConfirmationMail::class, fn ($mail) => $mail->hasTo('ada@example.com'));
});

it('does not register the same email twice for an event', function () {
    Mail::fake();

    $event = Event::factory()->for(User::factory())->create();
    $event->attendees()->create(['name' => 'Ada', 'email' => 'ada@example.com']);

    $this->post(route('events.attendees.store', $event), [
        'name' => 'Ada Again',
        'email' => 'ada@example.com',
    ])->assertRedirect();

    expect($event->attendees()->count())->toBe(1);
    Mail::assertNothingQueued();
});

it('validates attendee input', function () {
    $event = Event::factory()->for(User::factory())->create();

    $this->post(route('events.attendees.store', $event), ['name' => '', 'email' => 'nope'])
        ->assertSessionHasErrors(['name', 'email']);
});

it('sends 3-day and 24-hour reminders within their windows and stamps them', function () {
    Mail::fake();

    $user = User::factory()->create();

    $threeDayEvent = Event::factory()->for($user)->create([
        'created_time' => now()->addDays(3)->timestamp,
    ]);
    $oneDayEvent = Event::factory()->for($user)->create([
        'created_time' => now()->addDay()->timestamp,
    ]);
    $farEvent = Event::factory()->for($user)->create([
        'created_time' => now()->addDays(20)->timestamp,
    ]);

    $a = $threeDayEvent->attendees()->create(['name' => 'A', 'email' => 'a@example.com']);
    $b = $oneDayEvent->attendees()->create(['name' => 'B', 'email' => 'b@example.com']);
    $farEvent->attendees()->create(['name' => 'C', 'email' => 'c@example.com']);

    $this->artisan('events:send-reminders')->assertSuccessful();

    Mail::assertQueued(AttendeeReminderMail::class, fn ($m) => $m->hasTo('a@example.com') && $m->window === '3-day');
    Mail::assertQueued(AttendeeReminderMail::class, fn ($m) => $m->hasTo('b@example.com') && $m->window === '24-hour');
    Mail::assertNotQueued(AttendeeReminderMail::class, fn ($m) => $m->hasTo('c@example.com'));

    expect($a->fresh()->reminder_3d_sent_at)->not->toBeNull();
    expect($b->fresh()->reminder_24h_sent_at)->not->toBeNull();
});

it('does not resend reminders that were already sent', function () {
    Mail::fake();

    $event = Event::factory()->for(User::factory())->create([
        'created_time' => now()->addDays(3)->timestamp,
    ]);
    $event->attendees()->create([
        'name' => 'A',
        'email' => 'a@example.com',
        'reminder_3d_sent_at' => now(),
    ]);

    $this->artisan('events:send-reminders')->assertSuccessful();

    Mail::assertNotQueued(AttendeeReminderMail::class);
});
