<script setup lang="ts">
/* Homes and enquiries: which listings get seen, which get enquiries, and how many become tenancies. */
import { Link } from '@inertiajs/vue3';
import { CircleAlert, TrendingDown, TrendingUp } from '@lucide/vue';
import { computed } from 'vue';
import InsightList from '@/components/admin/analytics/InsightList.vue';
import FunnelSteps from '@/components/admin/charts/FunnelSteps.vue';
import MeterList from '@/components/admin/charts/MeterList.vue';
import TrendChart from '@/components/admin/charts/TrendChart.vue';
import Panel from '@/components/admin/Panel.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { hasValues, percent } from '@/lib/analytics';
import type { Series } from '@/lib/chart';
import { count, plural } from '@/lib/format';
import type {
    AnalyticsFilters,
    HomeMarketing,
    Insight,
    MarketingData,
} from '@/types/analytics';

const props = defineProps<{
    data: MarketingData;
    filters: AnalyticsFilters;
    insights: Insight[];
}>();

const trendSeries = computed<Series[]>(() => {
    const t = props.data.trend;
    const all: Series[] = [
        { key: 'enquiries', label: 'Enquiries', values: t.enquiries, slot: 1 },
        { key: 'viewings', label: 'Viewings', values: t.viewings, slot: 3 },
        {
            key: 'tenancies',
            label: 'New tenancies',
            values: t.tenancies,
            slot: 4,
        },
        {
            key: 'bookings',
            label: 'Direct bookings',
            values: t.bookings,
            slot: 2,
        },
    ];

    return all.filter((s, i) => i === 0 || hasValues(s.values));
});

const showShortStays = computed(() =>
    props.data.funnel.shortStay.some((s) => s.count > 0),
);
const rounded = (n: number | null) => (n === null ? null : Math.round(n));

/* Where each home stands on the website, in a word or two. */
function standing(home: HomeMarketing): {
    label: string;
    tone: 'neutral' | 'info' | 'good';
} {
    if (!home.published) {
        return { label: 'Not on the website', tone: 'neutral' };
    }

    if (home.letType === 'short_stay') {
        return { label: 'Taking bookings', tone: 'info' };
    }

    if (!home.onMarket) {
        return { label: 'All let', tone: 'good' };
    }

    return {
        label:
            home.letType === 'rooms'
                ? `${plural(home.roomsOnMarket, 'room')} free`
                : home.flexible
                  ? 'Free to let or book'
                  : 'Free to let',
        tone: 'info',
    };
}
</script>

<template>
    <div class="space-y-6">
        <Panel v-if="insights.length" title="In short">
            <InsightList :insights="insights" />
        </Panel>

        <Panel
            title="From enquiry to tenancy"
            :description="
                data.funnel.enquiryToViewing !== null
                    ? `${percent(data.funnel.enquiryToViewing)} of enquiries about renting led to a viewing, and ${percent(data.funnel.viewingToTenancy)} of viewings led to a tenancy.`
                    : 'How many people go from asking about a home to moving in.'
            "
        >
            <div class="grid gap-8 md:grid-cols-2">
                <div>
                    <h3 class="mb-4 font-semibold">Renting by the month</h3>
                    <FunnelSteps :steps="data.funnel.longTerm" />
                </div>
                <div v-if="showShortStays">
                    <h3 class="mb-4 font-semibold">Short stays</h3>
                    <FunnelSteps :steps="data.funnel.shortStay" :slot="3" />
                </div>
            </div>
        </Panel>

        <Panel title="Enquiries and viewings over time">
            <TrendChart
                title="Enquiries and viewings over time"
                type="line"
                :labels="data.trend.labels"
                :long-labels="data.trend.long"
                :series="trendSeries"
                :height="260"
            />
        </Panel>

        <Panel
            v-if="data.underperforming.length"
            title="Listings that need a look"
            description="Seen a lot, but few or no enquiries."
        >
            <ul class="space-y-5">
                <li
                    v-for="item in data.underperforming"
                    :key="item.name"
                    class="flex gap-3"
                >
                    <CircleAlert
                        class="mt-0.5 size-5 shrink-0 text-warn"
                        aria-hidden="true"
                    />
                    <div class="min-w-0">
                        <p class="font-semibold">{{ item.name }}</p>
                        <p>{{ item.reason }}</p>
                        <p class="mt-1 text-muted-foreground">{{ item.tip }}</p>
                        <Link
                            v-if="item.url"
                            :href="item.url"
                            class="mt-1.5 inline-block font-medium text-primary underline underline-offset-4"
                        >
                            Change the listing
                        </Link>
                    </div>
                </li>
            </ul>
        </Panel>

        <Panel
            title="Each home"
            :description="
                data.engagement.galleryRate !== null
                    ? `People opened the photos on ${percent(data.engagement.galleryRate)} of home page views, and the map on ${percent(data.engagement.mapRate)}.`
                    : undefined
            "
        >
            <ul class="grid gap-4 md:grid-cols-2">
                <li
                    v-for="home in data.homes"
                    :key="home.id"
                    class="rounded-xl border border-border p-4"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <div class="min-w-0">
                            <Link
                                :href="home.url"
                                class="text-lg font-semibold underline-offset-4 hover:underline"
                                >{{ home.name }}</Link
                            >
                            <p class="text-sm text-muted-foreground">
                                {{
                                    [home.letTypeLabel, home.price]
                                        .filter(Boolean)
                                        .join('. ')
                                }}
                            </p>
                        </div>
                        <StatusBadge v-bind="standing(home)" />
                    </div>
                    <dl
                        class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 sm:grid-cols-3"
                    >
                        <div>
                            <dt class="text-sm text-muted-foreground">Views</dt>
                            <dd class="tabular font-semibold">
                                {{ count(home.views) }}
                                <span
                                    v-if="rounded(home.change)"
                                    class="ml-1 inline-flex items-center gap-0.5 text-sm font-medium"
                                    :class="
                                        (home.change ?? 0) > 0
                                            ? 'text-good'
                                            : 'text-bad'
                                    "
                                >
                                    <TrendingUp
                                        v-if="(home.change ?? 0) > 0"
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    <TrendingDown
                                        v-else
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    {{
                                        count(
                                            Math.abs(rounded(home.change) ?? 0),
                                        )
                                    }}%<span class="sr-only">
                                        {{
                                            (home.change ?? 0) > 0
                                                ? 'up'
                                                : 'down'
                                        }}
                                        on {{ filters.comparedWith }}</span
                                    >
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-muted-foreground">
                                Enquiries
                            </dt>
                            <dd class="tabular font-semibold">
                                {{ count(home.enquiries) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-muted-foreground">
                                Viewings
                            </dt>
                            <dd class="tabular font-semibold">
                                {{ count(home.viewings) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-muted-foreground">
                                {{
                                    home.letType === 'short_stay'
                                        ? 'Bookings'
                                        : home.flexible
                                          ? 'Tenancies and bookings'
                                          : 'New tenancies'
                                }}
                            </dt>
                            <dd class="tabular font-semibold">
                                {{
                                    count(
                                        home.letType === 'short_stay'
                                            ? home.bookings
                                            : home.flexible
                                              ? home.tenancies + home.bookings
                                              : home.tenancies,
                                    )
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-muted-foreground">
                                Opened the photos
                            </dt>
                            <dd class="tabular font-semibold">
                                {{ count(home.gallery) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-muted-foreground">
                                Enquiries per 100 visitors
                            </dt>
                            <dd class="tabular font-semibold">
                                {{
                                    home.conversion === null
                                        ? 'None yet'
                                        : home.conversion
                                }}
                            </dd>
                        </div>
                    </dl>
                </li>
            </ul>
        </Panel>

        <Panel v-if="data.rooms.length" title="Each room" flush>
            <div class="overflow-x-auto">
                <table class="tabular w-full text-sm">
                    <thead>
                        <tr
                            class="border-b border-border text-left text-muted-foreground"
                        >
                            <th
                                scope="col"
                                class="px-5 py-2.5 font-medium sm:px-6"
                            >
                                Room
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Rent
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Views
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Enquiries
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Viewings
                            </th>
                            <th
                                scope="col"
                                class="py-2.5 pr-5 pl-3 text-right font-medium sm:pr-6"
                            >
                                Per 100 visitors
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="room in data.rooms"
                            :key="room.id"
                            class="border-b border-border/60 last:border-0"
                        >
                            <th
                                scope="row"
                                class="px-5 py-2.5 text-left font-normal sm:px-6"
                            >
                                <span class="block font-medium"
                                    >{{ room.home }}, {{ room.name }}</span
                                >
                                <span
                                    v-if="room.availability"
                                    class="block text-xs text-muted-foreground"
                                    >{{ room.availability }}</span
                                >
                            </th>
                            <td class="px-3 py-2.5 text-right">
                                {{ room.rentLabel ?? 'Not set' }}
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                {{ count(room.views) }}
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                {{ count(room.enquiries) }}
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                {{ count(room.viewings) }}
                            </td>
                            <td class="py-2.5 pr-5 pl-3 text-right sm:pr-6">
                                {{
                                    room.conversion === null
                                        ? 'None yet'
                                        : room.conversion
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Panel>

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            <Panel title="Where enquiries came from">
                <MeterList
                    :items="
                        data.sources.map((s) => ({
                            key: s.key,
                            label: s.label,
                            value: s.count,
                            hint: `${Math.round(s.share)}% of enquiries`,
                        }))
                    "
                    empty="No enquiries for these dates."
                />
                <template v-if="data.types.length">
                    <h3 class="mt-6 mb-3 font-semibold">
                        What people asked about
                    </h3>
                    <MeterList
                        :items="
                            data.types.map((t) => ({
                                key: t.key,
                                label: t.label,
                                value: t.count,
                            }))
                        "
                        :slot="3"
                    />
                </template>
            </Panel>

            <Panel
                title="Areas and prices"
                description="Views of the listings, and the enquiries they brought."
            >
                <MeterList
                    :items="
                        data.locations.areas.map((a) => ({
                            key: a.label,
                            label: a.label,
                            value: a.views,
                            hint: `${plural(a.homes, 'home')}, ${plural(a.enquiries, 'enquiry', 'enquiries')}`,
                        }))
                    "
                />
                <template v-if="data.prices.length">
                    <h3 class="mt-6 mb-3 font-semibold">Monthly rent</h3>
                    <MeterList
                        :items="
                            data.prices.map((p) => ({
                                key: p.label,
                                label: p.label,
                                value: p.views,
                                hint: `${plural(p.listings, 'listing')}, ${plural(p.enquiries, 'enquiry', 'enquiries')}`,
                            }))
                        "
                        :slot="2"
                    />
                </template>
            </Panel>
        </div>
    </div>
</template>
