<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BedDouble, CalendarDays, CircleCheck, Plus } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import FilterTabs from '@/components/admin/FilterTabs.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import ShortLetMeter from '@/components/admin/ShortLetMeter.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { date, plural } from '@/lib/format';
import { withQuery } from '@/lib/url';
import { create, index } from '@/routes/admin/bookings';
import { calendar as calendarPage } from '@/routes/admin';
import type { Paginated } from '@/types';

type BookingRow = {
    id: number;
    property: string | null;
    platform: string;
    platformLabel: string;
    status: 'enquiry' | 'confirmed' | 'cancelled' | 'blocked';
    statusLabel: string;
    guest_name: string | null;
    guests: number | null;
    check_in: string;
    check_out: string;
    nights: number;
    payout: string | null;
    cleaned: boolean;
    imported: boolean;
    url: string;
};

type HomeRow = {
    id: number;
    name: string;
    shortStay: boolean;
    limit: {
        applies: boolean;
        nights: number;
        limit: number;
        left: number;
        level: 'none' | 'fine' | 'close' | 'over';
    } | null;
};

const props = defineProps<{
    bookings: Paginated<BookingRow>;
    filters: { show: string; property: number | null };
    homes: HomeRow[];
}>();

const filters = useFilters(
    () => withQuery(index.url(), { show: props.filters.show }),
    { property: props.filters.property },
);
const shortStayHomes = computed(() =>
    props.homes.filter((h) => h.shortStay && h.limit),
);
const statusTone = {
    enquiry: 'info',
    confirmed: 'good',
    cancelled: 'neutral',
    blocked: 'neutral',
} as const;
</script>

<template>
    <PageHeader
        title="Short stays"
        description="Airbnb and direct bookings, and dates you've blocked off."
    >
        <template #actions>
            <Button as-child variant="outline" class="min-h-11">
                <Link :href="calendarPage.url()"
                    ><CalendarDays /> Calendar</Link
                >
            </Button>
            <Button as-child class="min-h-11">
                <Link :href="create.url()"><Plus /> Add a booking</Link>
            </Button>
        </template>
    </PageHeader>

    <div class="space-y-6">
        <div
            v-if="shortStayHomes.length"
            class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3"
        >
            <ShortLetMeter
                v-for="home in shortStayHomes"
                :key="home.id"
                :name="home.name"
                :limit="home.limit!"
            />
        </div>

        <div class="space-y-4">
            <FilterTabs
                :options="[
                    { value: 'upcoming', label: 'Coming up' },
                    { value: 'past', label: 'Past' },
                    { value: 'all', label: 'All' },
                ]"
                :current="props.filters.show"
                param="show"
                label="Which bookings"
                :query="{ property: filters.property }"
            />
            <div class="max-w-xs">
                <FormSelect
                    v-model="filters.property"
                    label="Home"
                    :options="
                        homes.map((h) => ({ value: h.id, label: h.name }))
                    "
                    placeholder="All homes"
                />
            </div>
        </div>

        <ul v-if="bookings.data.length" class="space-y-3">
            <li v-for="b in bookings.data" :key="b.id">
                <Link
                    :href="b.url"
                    class="group flex flex-wrap items-start justify-between gap-4 rounded-xl border border-border bg-card p-5 transition-colors hover:border-tyrian-400"
                    :class="b.status === 'cancelled' ? 'opacity-70' : ''"
                >
                    <span class="min-w-0">
                        <span
                            class="block text-lg font-semibold group-hover:underline group-hover:underline-offset-4"
                        >
                            {{
                                b.status === 'blocked'
                                    ? 'Blocked off'
                                    : (b.guest_name ?? 'Guest')
                            }}
                        </span>
                        <span class="block text-muted-foreground">{{
                            b.property
                        }}</span>
                        <span class="mt-1 block">
                            {{ date(b.check_in, 'shortWeekday') }} to
                            {{ date(b.check_out, 'shortWeekday') }},
                            {{ plural(b.nights, 'night')
                            }}<template v-if="b.guests"
                                >, {{ plural(b.guests, 'guest') }}</template
                            >
                        </span>
                    </span>
                    <span class="flex flex-col items-end gap-2 text-right">
                        <span class="flex flex-wrap justify-end gap-2">
                            <StatusBadge
                                :label="b.statusLabel"
                                :tone="statusTone[b.status]"
                            />
                            <StatusBadge
                                v-if="b.status !== 'blocked'"
                                :label="b.platformLabel"
                                tone="brand"
                            />
                        </span>
                        <span v-if="b.payout" class="tabular font-semibold">{{
                            b.payout
                        }}</span>
                        <span
                            v-if="b.status === 'confirmed'"
                            class="flex items-center gap-1 text-sm"
                            :class="
                                b.cleaned
                                    ? 'text-good'
                                    : 'text-muted-foreground'
                            "
                        >
                            <CircleCheck
                                v-if="b.cleaned"
                                class="size-4"
                                aria-hidden="true"
                            />
                            {{ b.cleaned ? 'Cleaned' : 'Not cleaned yet' }}
                        </span>
                    </span>
                </Link>
            </li>
        </ul>
        <EmptyState
            v-else
            :icon="BedDouble"
            title="No bookings here"
            description="Add a booking, or paste the Airbnb calendar link on the home's page so bookings come in by themselves."
        />

        <Pagination
            :links="bookings.links"
            :from="bookings.from"
            :to="bookings.to"
            :total="bookings.total"
        />
    </div>
</template>
