<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    Clock,
    Globe,
    MapPin,
    Tag,
    Users,
} from '@lucide/vue';
import { ref } from 'vue';
import RegisterDialog from '@/components/events/RegisterDialog.vue';
import { Badge } from '@/components/ui/badge';
import { statusLabel, statusVariant } from '@/lib/eventStatus';
import type { EventResource } from '@/types/events';

const props = defineProps<{
    event: EventResource;
    attendeeCount: number;
}>();

const activeImage = ref(props.event.images[0] ?? '');

const priceLabel =
    props.event.price === null || Number(props.event.price) === 0
        ? 'Free'
        : `${props.event.currency} ${Number(props.event.price).toFixed(2)}`;
</script>

<template>
    <Head :title="event.title" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6">
        <Link
            href="/events-visual-1"
            class="flex w-fit items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to events
        </Link>

        <!-- Hero image + thumbnails -->
        <div class="flex flex-col gap-3">
            <div
                class="relative aspect-[21/9] overflow-hidden rounded-2xl border"
            >
                <Transition
                    enter-from-class="opacity-0 scale-105"
                    enter-active-class="transition duration-500 ease-out"
                    mode="out-in"
                >
                    <img
                        :key="activeImage"
                        :src="activeImage"
                        :alt="event.title"
                        class="size-full object-cover"
                    />
                </Transition>
                <div class="absolute top-4 left-4 flex gap-2">
                    <Badge
                        :variant="statusVariant(event.status)"
                        class="capitalize shadow"
                        >{{ statusLabel(event.status) }}</Badge
                    >
                    <Badge variant="secondary" class="capitalize shadow">{{
                        event.type
                    }}</Badge>
                </div>
            </div>
            <div v-if="event.images.length > 1" class="flex gap-3">
                <button
                    v-for="image in event.images"
                    :key="image"
                    type="button"
                    class="relative aspect-video w-24 overflow-hidden rounded-lg border-2 transition-all"
                    :class="
                        image === activeImage
                            ? 'border-primary'
                            : 'border-transparent opacity-70 hover:opacity-100'
                    "
                    @click="activeImage = image"
                >
                    <img
                        :src="image"
                        :alt="`${event.title} thumbnail`"
                        class="size-full object-cover"
                    />
                </button>
            </div>
        </div>

        <div class="grid gap-8 lg:grid-cols-3">
            <div class="flex flex-col gap-4 lg:col-span-2">
                <h1 class="text-3xl font-bold tracking-tight">
                    {{ event.title }}
                </h1>
                <p class="leading-relaxed text-muted-foreground">
                    {{ event.description }}
                </p>
            </div>

            <aside class="flex flex-col gap-4 rounded-2xl border bg-card p-5">
                <dl class="flex flex-col gap-4 text-sm">
                    <div class="flex gap-3">
                        <CalendarDays
                            class="size-5 shrink-0 text-muted-foreground"
                        />
                        <div>
                            <dt class="font-medium">Date & time</dt>
                            <dd class="text-muted-foreground">
                                {{ event.starts_at_local ?? 'TBA' }}
                            </dd>
                            <dd
                                v-if="event.timezone_abbr"
                                class="flex items-center gap-1 text-xs text-muted-foreground"
                            >
                                <Clock class="size-3" /> Local time ({{
                                    event.timezone
                                }})
                            </dd>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <MapPin class="size-5 shrink-0 text-muted-foreground" />
                        <div>
                            <dt class="font-medium">Location</dt>
                            <dd class="text-muted-foreground">
                                {{ event.location?.label ?? 'TBA' }}
                            </dd>
                            <dd
                                v-if="event.venue"
                                class="text-xs text-muted-foreground"
                            >
                                {{ event.venue }}
                            </dd>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <Tag class="size-5 shrink-0 text-muted-foreground" />
                        <div>
                            <dt class="font-medium">Price</dt>
                            <dd class="text-muted-foreground">
                                {{ priceLabel }}
                            </dd>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <Users class="size-5 shrink-0 text-muted-foreground" />
                        <div>
                            <dt class="font-medium">Attendees</dt>
                            <dd class="text-muted-foreground">
                                {{ attendeeCount }} registered
                            </dd>
                        </div>
                    </div>
                    <div v-if="event.latitude" class="flex gap-3">
                        <Globe class="size-5 shrink-0 text-muted-foreground" />
                        <div>
                            <dt class="font-medium">Coordinates</dt>
                            <dd class="font-mono text-xs text-muted-foreground">
                                {{ event.latitude?.toFixed(4) }},
                                {{ event.longitude?.toFixed(4) }}
                            </dd>
                        </div>
                    </div>
                </dl>

                <RegisterDialog
                    :event-id="event.id"
                    :event-title="event.title"
                />
            </aside>
        </div>
    </div>
</template>
