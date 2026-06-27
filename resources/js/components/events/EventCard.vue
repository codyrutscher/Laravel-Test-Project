<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays, MapPin } from '@lucide/vue';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { statusLabel, statusVariant } from '@/lib/eventStatus';
import type { EventResource } from '@/types/events';

defineProps<{ event: EventResource }>();

// Cross-fade between the event's images on hover.
const activeImage = ref(0);
</script>

<template>
    <Link
        :href="`/events/${event.id}`"
        class="group relative flex flex-col overflow-hidden rounded-2xl border bg-card shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl"
    >
        <div
            class="relative aspect-[16/10] overflow-hidden"
            @mouseenter="activeImage = event.images.length > 1 ? 1 : 0"
            @mouseleave="activeImage = 0"
        >
            <img
                v-for="(image, index) in event.images"
                :key="image"
                :src="image"
                :alt="`${event.title} artwork`"
                loading="lazy"
                class="absolute inset-0 size-full object-cover transition-opacity duration-500"
                :class="index === activeImage ? 'opacity-100' : 'opacity-0'"
            />
            <div
                class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"
            ></div>
            <Badge
                :variant="statusVariant(event.status)"
                class="absolute top-3 right-3 capitalize shadow"
            >
                {{ statusLabel(event.status) }}
            </Badge>
            <span
                class="absolute top-3 left-3 rounded-full bg-black/40 px-2.5 py-1 text-xs font-medium text-white capitalize backdrop-blur"
            >
                {{ event.type }}
            </span>
        </div>

        <div class="flex flex-1 flex-col gap-2 p-4">
            <h3 class="line-clamp-1 font-semibold tracking-tight">
                {{ event.title }}
            </h3>
            <p class="line-clamp-2 text-sm text-muted-foreground">
                {{ event.description }}
            </p>

            <div
                class="mt-auto flex flex-col gap-1.5 pt-2 text-xs text-muted-foreground"
            >
                <span class="flex items-center gap-1.5">
                    <CalendarDays class="size-3.5 shrink-0" />
                    {{ event.starts_at_local ?? 'Date TBA' }}
                </span>
                <span class="flex items-center gap-1.5">
                    <MapPin class="size-3.5 shrink-0" />
                    {{ event.location?.label ?? 'Location TBA' }}
                </span>
            </div>
        </div>
    </Link>
</template>
