# Solution Notes — Event Visuals

A short walkthrough of what I built and the decisions behind it.

## The two views

Both pages read from the same `/events/data` endpoint (via the `useEventFeed`
composable) and share one filter bar, but present the data in deliberately
different ways:

- **Visual 1 — Gallery** (`/events-visual-1`): a responsive card grid that leads
  with imagery. Cards cross-fade between an event's images on hover and lift on
  focus. Best for browsing by vibe.
- **Visual 2 — Timeline** (`/events-visual-2`): a chronological agenda grouped
  into sticky date headers down a vertical timeline, with each event showing its
  venue-local start time. Best for planning.

`/events` is now a small landing page that points to both. Sharing the data
layer keeps the two views consistent in behaviour while looking distinct.

## Images (end to end, served locally)

The dataset ships without images and has up to 1.25M rows, so per-event image
records aren't practical. Instead:

- `scripts/generate-placeholders.mjs` generates 24 themed SVGs (3 variants ×
  8 categories) into `public/images/events`. They're served locally — no
  external/hotlinked URLs.
- `App\Support\EventImages` deterministically maps each event (by UUID + category)
  to **two or three** of those files, so an event always shows the same images
  but the set varies across events.

Swapping in real photography later is just a matter of dropping files into that
folder and adjusting the mapping.

## Addresses from coordinates

Events only carry lat/lng, and the seeder jitters every event (±0.5°) around a
fixed set of known city anchors. Rather than call an external geocoder millions
of times, `App\Support\CityDirectory` resolves a coordinate to its **nearest
anchor offline**. This is fast, deterministic, and network-free. The same
anchors power the **location filter** (a city selection becomes a lat/lng
bounding-box query).

## Timezones

Events are stored in UTC (`created_time` is a Unix timestamp). Each event is
presented in **its venue's local timezone**, resolved from the coordinates,
since that's what someone attending physically cares about. The API also returns
the raw UTC ISO string and the IANA timezone, so the client can re-render in the
viewer's timezone if needed (the timeline does this for the per-event time).

## Filtering

The filter bar covers **location** and **date** (from/to) as required, plus
category and status. Filters are applied server-side in `EventController` and
reflected in the URL so a filtered view is shareable. Results paginate (24 per
page) with infinite scroll.

## Attendees & emails

- `POST /events/{event}/attendees` registers interest (name + email), enforces
  one registration per email per event, and queues a **confirmation email**.
- `App\Console\Commands\SendEventReminders` sends **3-day** and **24-hour**
  reminders. It's scheduled hourly (`routes/console.php`) and stamps
  `reminder_3d_sent_at` / `reminder_24h_sent_at` so reminders never double-send.
  Each run matches attendees whose event start falls in the relevant window.
- All mail is queued (`ShouldQueue`) so requests stay fast. Locally `MAIL_MAILER`
  defaults to `log`, so emails land in `storage/logs/laravel.log`.

## Decisions & trade-offs

- **Presenter pattern** (`App\Support\EventPresenter`) centralises the shape the
  frontend and emails consume, keeping the controller and mailables thin.
- **Offline geocoding** trades pinpoint accuracy for speed and zero external
  dependencies — a good fit given the dataset is synthetic and anchored.
- **No auth on registration**: the brief asks to "let people register interest",
  so registration is open (name + email). In production I'd add rate limiting and
  email verification before the confirmation send.
- Reminders run hourly with idempotent stamping rather than per-event scheduled
  jobs, which scales cleanly to the large dataset.

## Running it

```bash
cp .env.example .env
composer install && npm install
php artisan key:generate
touch database/database.sqlite
php artisan migrate
node scripts/generate-placeholders.mjs      # generate local placeholder images
SEED_ROWS=5000 php artisan db:seed          # smaller dev dataset (default is 1.25M)
npm run build                               # or: npm run dev
php artisan serve
# reminders: php artisan events:send-reminders  (scheduled hourly via the scheduler)
```

## Tests

`tests/Feature/EventListingTest.php` and `tests/Feature/AttendeeTest.php` cover
the data contract, all filters (status/date/location), local images, registration
+ confirmation email, and the 3-day / 24-hour reminder windows. Full suite:
`php artisan test` (50 passing).
