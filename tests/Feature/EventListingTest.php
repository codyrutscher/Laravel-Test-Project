<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the events listing shell without authentication', function () {
    $this->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Index')
            ->has('statuses', 4)
            ->has('types', 8)
            ->has('cities')
        );
});

it('returns a json page of presented events with load stats for lazy loading', function () {
    $user = User::factory()->create(['name' => 'Ada Lovelace']);
    Event::factory()->for($user)->create([
        'type' => 'concert',
        'status' => 'published',
        'created_time' => 1_700_000_000,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'payload' => ['name' => 'Synthwave Night', 'schedule' => ['ends_at' => 1_700_007_200]],
    ]);

    $this->getJson(route('events.data'))
        ->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'title', 'type', 'status', 'images', 'location', 'starts_at_local']],
            'current_page',
            'last_page',
            'total',
            'stats' => ['ms', 'bytes'],
        ])
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.type', 'concert')
        ->assertJsonPath('data.0.title', 'Synthwave Night')
        ->assertJsonPath('data.0.location.city', 'New York');
});

it('serves two or more local images per event', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create(['type' => 'festival']);

    $images = $event->images();

    expect(count($images))->toBeGreaterThanOrEqual(2);
    foreach ($images as $image) {
        expect($image)->toStartWith('/images/events/');
    }
});

it('filters the data endpoint by status', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['status' => 'published']);
    Event::factory()->for($user)->create(['status' => 'cancelled']);

    $this->getJson(route('events.data', ['status' => 'cancelled']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.status', 'cancelled');
});

it('filters the data endpoint by date range', function () {
    $user = User::factory()->create();
    Event::factory()->for($user)->create(['created_time' => strtotime('2024-06-15 12:00:00')]);
    Event::factory()->for($user)->create(['created_time' => strtotime('2025-06-15 12:00:00')]);

    $this->getJson(route('events.data', ['from' => '2025-01-01', 'to' => '2025-12-31']))
        ->assertOk()
        ->assertJsonPath('total', 1);
});

it('filters the data endpoint by location', function () {
    $user = User::factory()->create();
    // New York anchor.
    Event::factory()->for($user)->create(['latitude' => 40.7128, 'longitude' => -74.0060]);
    // London anchor.
    Event::factory()->for($user)->create(['latitude' => 51.5074, 'longitude' => -0.1278]);

    $this->getJson(route('events.data', ['city' => 'new-york']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.location.city', 'New York');
});

it('shows an event detail page with presented data', function () {
    $user = User::factory()->create();
    $event = Event::factory()->for($user)->create([
        'payload' => ['name' => 'Global Tech Summit'],
        'latitude' => 51.5074,
        'longitude' => -0.1278,
    ]);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.id', $event->id)
            ->where('event.title', 'Global Tech Summit')
            ->where('event.location.city', 'London')
            ->has('attendeeCount')
        );
});

it('renders the two visualization pages and the dashboard without authentication', function () {
    $this->get(route('events.visual1'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Events/VisualOne'));
    $this->get(route('events.visual2'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Events/VisualTwo'));
    $this->get(route('dashboard'))->assertOk();
});
