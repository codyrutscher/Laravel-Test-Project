import { computed, reactive, ref } from 'vue';
import type {
    EventDataResponse,
    EventFilters,
    EventResource,
} from '@/types/events';

/**
 * Shared data layer for both visual pages: holds the filter state, fetches
 * paginated events from /events/data, and exposes infinite-scroll helpers.
 * Keeping this in one place means the two pages stay visually distinct while
 * behaving consistently.
 */
export function useEventFeed(initial: EventFilters) {
    const filters = reactive<EventFilters>({
        status: initial.status ?? null,
        type: initial.type ?? null,
        city: initial.city ?? null,
        from: initial.from ?? null,
        to: initial.to ?? null,
    });

    const events = ref<EventResource[]>([]);
    const page = ref(0);
    const lastPage = ref<number | null>(null);
    const total = ref<number | null>(null);
    const loading = ref(false);
    const loadedOnce = ref(false);

    const hasMore = computed(
        () => lastPage.value === null || page.value < lastPage.value,
    );

    async function loadMore() {
        if (loading.value || !hasMore.value) {
            return;
        }

        loading.value = true;

        const params = new URLSearchParams({ page: String(page.value + 1) });

        if (filters.status) {
            params.set('status', filters.status);
        }

        if (filters.type) {
            params.set('type', filters.type);
        }

        if (filters.city) {
            params.set('city', filters.city);
        }

        if (filters.from) {
            params.set('from', filters.from);
        }

        if (filters.to) {
            params.set('to', filters.to);
        }

        try {
            const response = await fetch(`/events/data?${params.toString()}`, {
                headers: { Accept: 'application/json' },
            });
            const payload: EventDataResponse = await response.json();

            events.value.push(...payload.data);
            page.value = payload.current_page;
            lastPage.value = payload.last_page;
            total.value = payload.total;
            loadedOnce.value = true;
        } finally {
            loading.value = false;
        }
    }

    function reset() {
        events.value = [];
        page.value = 0;
        lastPage.value = null;
        total.value = null;
        loadedOnce.value = false;
    }

    function applyFilters() {
        reset();
        // Keep the URL shareable without triggering an Inertia visit.
        const url = new URL(window.location.href);
        (['status', 'type', 'city', 'from', 'to'] as const).forEach((key) => {
            if (filters[key]) {
                url.searchParams.set(key, filters[key] as string);
            } else {
                url.searchParams.delete(key);
            }
        });
        window.history.replaceState({}, '', url);
        loadMore();
    }

    function clearFilters() {
        filters.status = null;
        filters.type = null;
        filters.city = null;
        filters.from = null;
        filters.to = null;
        applyFilters();
    }

    const hasActiveFilters = computed(
        () =>
            !!(
                filters.status ||
                filters.type ||
                filters.city ||
                filters.from ||
                filters.to
            ),
    );

    return {
        filters,
        events,
        total,
        loading,
        loadedOnce,
        hasMore,
        hasActiveFilters,
        loadMore,
        applyFilters,
        clearFilters,
    };
}
