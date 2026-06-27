<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\CityDirectory;
use App\Support\EventPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /** Categories present in the seeded dataset. */
    private const TYPES = ['concert', 'conference', 'meetup', 'workshop', 'festival', 'sports', 'networking', 'exhibition'];

    public function index(Request $request): Response
    {
        // The two "visual" routes reuse this action via a route default, so a
        // single set of filter props powers all three browsing experiences.
        $view = $request->route()->defaults['view'] ?? 'Events/Index';

        return Inertia::render($view, [
            'filters' => $this->filterState($request),
            'statuses' => ['draft', 'published', 'cancelled', 'sold_out'],
            'types' => self::TYPES,
            'cities' => CityDirectory::options(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        [$events, $stats] = $this->loadListing($request);

        return response()->json([
            'data' => array_map(
                fn (Event $event) => (new EventPresenter($event))->toArray(),
                $events->items(),
            ),
            'current_page' => $events->currentPage(),
            'last_page' => $events->lastPage(),
            'total' => $events->total(),
            'stats' => $stats,
        ]);
    }

    public function show(Event $event): Response
    {
        $event->load('user');

        return Inertia::render('Events/Show', [
            'event' => (new EventPresenter($event))->toArray(),
            'attendeeCount' => $event->attendees()->count(),
        ]);
    }

    /**
     * Shared filter state for the page props and the data endpoint.
     *
     * @return array{status: string|null, type: string|null, city: string|null, from: string|null, to: string|null}
     */
    private function filterState(Request $request): array
    {
        return [
            'status' => $request->input('status'),
            'type' => $request->input('type'),
            'city' => $request->input('city'),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
        ];
    }

    /**
     * @return array{0: LengthAwarePaginator<int, Event>, 1: array{ms: int, bytes: int}}
     */
    private function loadListing(Request $request): array
    {
        $start = microtime(true);

        $events = Event::query()
            ->with('user')
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->input('from'), function ($q, $from) {
                $q->where('created_time', '>=', CarbonImmutable::parse($from)->startOfDay()->timestamp);
            })
            ->when($request->input('to'), function ($q, $to) {
                $q->where('created_time', '<=', CarbonImmutable::parse($to)->endOfDay()->timestamp);
            })
            ->when($request->input('city'), function ($q, $city) {
                $box = CityDirectory::boundingBox($city);
                if ($box !== null) {
                    [$minLat, $maxLat, $minLng, $maxLng] = $box;
                    $q->whereBetween('latitude', [$minLat, $maxLat])
                        ->whereBetween('longitude', [$minLng, $maxLng]);
                }
            })
            ->orderBy('created_time')
            ->paginate(24)
            ->withQueryString();

        $stats = [
            'ms' => (int) round((microtime(true) - $start) * 1000),
            'bytes' => strlen((string) json_encode($events->items())),
        ];

        return [$events, $stats];
    }
}
