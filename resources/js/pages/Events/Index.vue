<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarRange, LayoutGrid } from '@lucide/vue';

defineProps<{
    filters: unknown;
    statuses: string[];
    types: string[];
    cities: unknown[];
}>();
</script>

<template>
    <Head title="Events" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-8 p-4 sm:p-6">
        <header class="flex flex-col gap-2 pt-6 text-center">
            <h1 class="text-4xl font-bold tracking-tight">Event Visuals</h1>
            <p class="mx-auto max-w-xl text-muted-foreground">
                Two ways to explore the same lineup. Pick a view that suits how
                you like to browse.
            </p>
        </header>

        <div class="grid gap-6 sm:grid-cols-2">
            <Link
                href="/events-visual-1"
                class="group relative flex flex-col gap-3 overflow-hidden rounded-2xl border bg-gradient-to-br from-violet-500/10 to-pink-500/10 p-6 transition-all hover:-translate-y-1 hover:shadow-xl"
            >
                <LayoutGrid class="size-8 text-violet-500" />
                <h2 class="text-xl font-semibold">Gallery</h2>
                <p class="text-sm text-muted-foreground">
                    A visual card grid with imagery front and centre. Great for
                    browsing by vibe.
                </p>
                <span
                    class="mt-2 flex items-center gap-1 text-sm font-medium text-primary"
                >
                    Open gallery
                    <ArrowRight
                        class="size-4 transition-transform group-hover:translate-x-1"
                    />
                </span>
            </Link>

            <Link
                href="/events-visual-2"
                class="group relative flex flex-col gap-3 overflow-hidden rounded-2xl border bg-gradient-to-br from-sky-500/10 to-emerald-500/10 p-6 transition-all hover:-translate-y-1 hover:shadow-xl"
            >
                <CalendarRange class="size-8 text-sky-500" />
                <h2 class="text-xl font-semibold">Timeline</h2>
                <p class="text-sm text-muted-foreground">
                    A chronological agenda grouped by date, with venue-local
                    times. Great for planning.
                </p>
                <span
                    class="mt-2 flex items-center gap-1 text-sm font-medium text-primary"
                >
                    Open timeline
                    <ArrowRight
                        class="size-4 transition-transform group-hover:translate-x-1"
                    />
                </span>
            </Link>
        </div>
    </div>
</template>
