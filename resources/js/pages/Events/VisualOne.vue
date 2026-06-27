<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { LayoutGrid, Loader2 } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import EventCard from '@/components/events/EventCard.vue';
import EventFilterBar from '@/components/events/EventFilterBar.vue';
import { Skeleton } from '@/components/ui/skeleton';
import { useEventFeed } from '@/composables/useEventFeed';
import { useInfiniteScroll } from '@/composables/useInfiniteScroll';
import type { CityOption, EventFilters } from '@/types/events';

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
</script>

<template>
    <Head title="Events Gallery" />

    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6">
        <header class="flex flex-col gap-1">
            <div
                class="flex items-center gap-2 text-sm font-medium text-muted-foreground"
            >
                <LayoutGrid class="size-4" />
                Gallery
            </div>
            <h1 class="text-3xl font-bold tracking-tight">Discover events</h1>
            <p class="text-muted-foreground">
                Browse the lineup as a visual card grid. Filter by location,
                date and category.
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

        <!-- Initial skeletons -->
        <div
            v-if="!feed.loadedOnce.value && feed.loading.value"
            class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <Skeleton
                v-for="n in 8"
                :key="n"
                class="aspect-[16/10] rounded-2xl"
            />
        </div>

        <TransitionGroup
            v-else
            tag="div"
            class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            enter-from-class="opacity-0 translate-y-4"
            enter-active-class="transition duration-300 ease-out"
        >
            <EventCard
                v-for="event in feed.events.value"
                :key="event.id"
                :event="event"
            />
        </TransitionGroup>

        <div
            v-if="feed.loadedOnce.value && feed.events.value.length === 0"
            class="rounded-xl border border-dashed py-16 text-center text-muted-foreground"
        >
            No events match your filters. Try widening your search.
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
