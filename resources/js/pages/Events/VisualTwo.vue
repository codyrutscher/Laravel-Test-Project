<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarRange, Clock, Loader2, MapPin } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import EventFilterBar from '@/components/events/EventFilterBar.vue';
import { Badge } from '@/components/ui/badge';
import { Skeleton } from '@/components/ui/skeleton';
import { useEventFeed } from '@/composables/useEventFeed';
import { useInfiniteScroll } from '@/composables/useInfiniteScroll';
import { statusLabel, statusVariant } from '@/lib/eventStatus';
import type { CityOption, EventFilters, EventResource } from '@/types/events';

const props = defineProps<{
    filters: EventFilters;
    statuses: string[];
    types: string[];
    cities: CityOption[];
}>();

const feed = useEventFeed(props.filters);

const sentinel = ref<HTMLElement | null>(null);
useInfiniteScroll(sentinel, feed.loadMore);

onMounted(feed.loadMore);

// Group the chronologically-sorted events into date buckets for the timeline.
const groups = computed(() => {
    const buckets = new Map<
        string,
        { label: string; events: EventResource[] }
    >();

    for (const event of feed.events.value) {
        const key = event.starts_at_local_short ?? 'Date TBA';

        if (!buckets.has(key)) {
            buckets.set(key, { label: key, events: [] });
        }

        buckets.get(key)!.events.push(event);
    }

    return [...buckets.values()];
});

function timeOnly(event: EventResource): string {
    if (!event.starts_at_utc) {
        return 'TBA';
    }

    return new Date(event.starts_at_utc).toLocaleTimeString([], {
        hour: 'numeric',
        minute: '2-digit',
        timeZone: event.timezone,
    });
}
</script>

<template>
    <Head title="Events Timeline" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6">
        <header class="flex flex-col gap-1">
            <div
                class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
            >
                <CalendarRange class="size-4" />
                Timeline
            </div>
            <h1 class="text-3xl font-bold tracking-tight">What's coming up</h1>
            <p class="text-muted-foreground">
                Events laid out chronologically. Times shown in each venue's
                local timezone.
            </p>
        </header>

        <EventFilterBar
            v-model:filters="feed.filters"
            :cities="cities"
            :statuses="statuses"
            :types="types"
            :total="feed.total.value"
            :has-active-filters="feed.hasActiveFilters.value"
            @apply="feed.applyFilters"
            @clear="feed.clearFilters"
        />

        <div
            v-if="!feed.loadedOnce.value && feed.loading.value"
            class="flex flex-col gap-4"
        >
            <Skeleton v-for="n in 6" :key="n" class="h-28 rounded-xl" />
        </div>

        <div
            v-else-if="feed.loadedOnce.value && feed.events.value.length === 0"
            class="rounded-xl border border-dashed py-16 text-center text-muted-foreground"
        >
            No events match your filters. Try widening your search.
        </div>

        <div v-else class="relative flex flex-col gap-8">
            <section
                v-for="group in groups"
                :key="group.label"
                class="relative"
            >
                <!-- Sticky date header -->
                <div class="sticky top-2 z-10 mb-4 flex items-center gap-3">
                    <span
                        class="rounded-full bg-primary px-3 py-1 text-sm font-semibold text-primary-foreground shadow"
                    >
                        {{ group.label }}
                    </span>
                    <span class="h-px flex-1 bg-border"></span>
                </div>

                <ol
                    class="relative ml-3 flex flex-col gap-4 border-l-2 border-dashed border-border pl-6"
                >
                    <li
                        v-for="event in group.events"
                        :key="event.id"
                        class="relative animate-in duration-300 fade-in slide-in-from-left-2"
                    >
                        <span
                            class="absolute top-5 -left-[31px] size-3.5 rounded-full border-2 border-background bg-primary"
                        ></span>
                        <Link
                            :href="`/events/${event.id}`"
                            class="group flex gap-4 overflow-hidden rounded-xl border bg-card p-3 transition-all hover:shadow-md"
                        >
                            <img
                                :src="event.images[0]"
                                :alt="`${event.title} artwork`"
                                loading="lazy"
                                class="hidden size-24 shrink-0 rounded-lg object-cover transition-transform duration-300 group-hover:scale-105 sm:block"
                            />
                            <div class="flex min-w-0 flex-1 flex-col gap-1">
                                <div
                                    class="flex items-start justify-between gap-2"
                                >
                                    <h3 class="line-clamp-1 font-semibold">
                                        {{ event.title }}
                                    </h3>
                                    <Badge
                                        :variant="statusVariant(event.status)"
                                        class="shrink-0 capitalize"
                                    >
                                        {{ statusLabel(event.status) }}
                                    </Badge>
                                </div>
                                <p
                                    class="line-clamp-1 text-sm text-muted-foreground"
                                >
                                    {{ event.description }}
                                </p>
                                <div
                                    class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground"
                                >
                                    <span class="flex items-center gap-1.5">
                                        <Clock class="size-3.5" />
                                        {{ timeOnly(event) }}
                                        {{ event.timezone_abbr }}
                                    </span>
                                    <span class="flex items-center gap-1.5">
                                        <MapPin class="size-3.5" />
                                        {{
                                            event.location?.label ??
                                            'Location TBA'
                                        }}
                                    </span>
                                    <span class="capitalize">{{
                                        event.type
                                    }}</span>
                                </div>
                            </div>
                        </Link>
                    </li>
                </ol>
            </section>
        </div>

        <div ref="sentinel" class="h-4"></div>

        <div
            v-if="feed.loading.value && feed.loadedOnce.value"
            class="flex justify-center py-4 text-muted-foreground"
        >
            <Loader2 class="size-5 animate-spin" />
        </div>
    </div>
</template>
