<script setup lang="ts">
import { Search, X } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import type { CityOption, EventFilters } from '@/types/events';

const props = defineProps<{
    cities: CityOption[];
    statuses: string[];
    types: string[];
    hasActiveFilters: boolean;
    total: number | null;
}>();

// The filter state is a reactive object owned by the page (via useEventFeed),
// exposed here as a two-way model so the inputs can write straight to it.
const filters = defineModel<EventFilters>('filters', { required: true });

const emit = defineEmits<{
    apply: [];
    clear: [];
}>();

// Group cities by country for an organised dropdown.
const groupedCities = computed(() => {
    const groups: Record<string, CityOption[]> = {};

    for (const city of props.cities) {
        (groups[city.country] ??= []).push(city);
    }

    return Object.entries(groups).sort(([a], [b]) => a.localeCompare(b));
});
</script>

<template>
    <div class="rounded-xl border bg-card/60 p-4 backdrop-blur">
        <form
            class="flex flex-wrap items-end gap-3"
            @submit.prevent="emit('apply')"
        >
            <div class="flex min-w-[9rem] flex-1 flex-col gap-1">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="f-city"
                    >Location</label
                >
                <select
                    id="f-city"
                    v-model="filters.city"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option :value="null">All locations</option>
                    <optgroup
                        v-for="[country, list] in groupedCities"
                        :key="country"
                        :label="country"
                    >
                        <option
                            v-for="city in list"
                            :key="city.slug"
                            :value="city.slug"
                        >
                            {{ city.label }}
                        </option>
                    </optgroup>
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="f-from"
                    >From date</label
                >
                <input
                    id="f-from"
                    v-model="filters.from"
                    type="date"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                />
            </div>

            <div class="flex flex-col gap-1">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="f-to"
                    >To date</label
                >
                <input
                    id="f-to"
                    v-model="filters.to"
                    type="date"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                />
            </div>

            <div class="flex min-w-[8rem] flex-col gap-1">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="f-type"
                    >Category</label
                >
                <select
                    id="f-type"
                    v-model="filters.type"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm capitalize"
                >
                    <option :value="null">All categories</option>
                    <option
                        v-for="t in types"
                        :key="t"
                        :value="t"
                        class="capitalize"
                    >
                        {{ t }}
                    </option>
                </select>
            </div>

            <div class="flex min-w-[8rem] flex-col gap-1">
                <label
                    class="text-xs font-medium text-muted-foreground"
                    for="f-status"
                    >Status</label
                >
                <select
                    id="f-status"
                    v-model="filters.status"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm capitalize"
                >
                    <option :value="null">Any status</option>
                    <option v-for="s in statuses" :key="s" :value="s">
                        {{ s.replace('_', ' ') }}
                    </option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <Button type="submit">
                    <Search class="size-4" />
                    Apply
                </Button>
                <Button
                    v-if="hasActiveFilters"
                    type="button"
                    variant="ghost"
                    @click="emit('clear')"
                >
                    <X class="size-4" />
                    Clear
                </Button>
            </div>
        </form>

        <p v-if="total !== null" class="mt-3 text-xs text-muted-foreground">
            {{ total.toLocaleString() }} event{{ total === 1 ? '' : 's' }} match
            your filters
        </p>
    </div>
</template>
