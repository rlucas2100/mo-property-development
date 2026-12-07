<script setup lang="ts">
/* Website visitors: how many, how they found the site, what they used, where they were and when. */
import { Link } from '@inertiajs/vue3';
import { Info } from '@lucide/vue';
import { computed } from 'vue';
import CardRow from '@/components/admin/analytics/CardRow.vue';
import InsightList from '@/components/admin/analytics/InsightList.vue';
import DoughnutChart from '@/components/admin/charts/DoughnutChart.vue';
import type { RingPart } from '@/components/admin/charts/DoughnutChart.vue';
import HeatmapGrid from '@/components/admin/charts/HeatmapGrid.vue';
import MeterList from '@/components/admin/charts/MeterList.vue';
import TrendChart from '@/components/admin/charts/TrendChart.vue';
import VisitorMap from '@/components/admin/charts/VisitorMap.vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import Panel from '@/components/admin/Panel.vue';
import { hasValues } from '@/lib/analytics';
import type { Series } from '@/lib/chart';
import { formatValue } from '@/lib/chart';
import { count, plural } from '@/lib/format';
import type {
    AnalyticsFilters,
    Insight,
    ShareRow,
    VisitorData,
} from '@/types/analytics';

const props = defineProps<{
    data: VisitorData;
    filters: AnalyticsFilters;
    insights: Insight[];
    geoipSettingsUrl: string | null;
}>();

const sentence = (text: string) => text.charAt(0).toUpperCase() + text.slice(1);
const any = computed(() => hasValues(props.data.series.visits));

const visitSeries = computed<Series[]>(() => [
    {
        key: 'visits',
        label: 'Visits',
        values: props.data.series.visits,
        slot: 1,
    },
    ...(hasValues(props.data.series.previousVisits)
        ? [
              {
                  key: 'before',
                  label: sentence(props.filters.comparedWith),
                  values: props.data.series.previousVisits,
                  slot: 2,
              },
          ]
        : []),
]);

/* Each kind of device keeps its colour, whatever order they come in. */
const deviceSlots: Record<string, number> = {
    mobile: 1,
    desktop: 3,
    tablet: 2,
};
const devices = computed<RingPart[]>(() =>
    props.data.devices.map((d) => ({
        key: d.key,
        label: d.label,
        value: d.visits,
        slot: deviceSlots[d.key] ?? 5,
    })),
);

const shares = (rows: ShareRow[], limit = 8) =>
    rows.slice(0, limit).map((r) => ({
        key: r.key,
        label: r.label,
        value: r.share,
        hint: plural(r.visits, 'visit'),
    }));

const towns = computed(() =>
    props.data.cities
        .slice(0, 8)
        .map((c) => ({ key: c.key, label: c.label, value: c.visits })),
);
const mapped = computed(() =>
    props.data.cities.some((c) => c.lat !== null && c.lng !== null),
);

const weekdaySeries = computed<Series[]>(() => [
    {
        key: 'average',
        label: 'Average visits',
        values: props.data.weekdays.map((w) => w.average),
        slot: 1,
    },
]);

const peakText = computed(() => {
    const p = props.data.peak;

    return p.day && p.hourLabel
        ? `The busiest day is ${p.day}, and the busiest time is ${p.hourLabel}.`
        : null;
});
</script>

<template>
    <div class="space-y-6">
        <Panel v-if="insights.length" title="In short">
            <InsightList :insights="insights" />
        </Panel>

        <CardRow :cards="data.cards" :compared-with="filters.comparedWith" />

        <p
            v-if="data.scopeNote"
            class="flex gap-3 rounded-xl border border-sky-200 bg-sky-50 px-5 py-3.5 text-sky-900 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-200"
        >
            <Info class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            {{ data.scopeNote }}
        </p>

        <Panel
            title="Visits over time"
            :description="
                data.consent.rate !== null
                    ? `Only people who said yes to statistics are counted: ${Math.round(data.consent.rate)}% of those who answered the cookie banner. The real number of visitors is higher.`
                    : 'Only people who say yes to statistics in the cookie banner are counted.'
            "
        >
            <TrendChart
                v-if="any"
                title="Visits over time"
                type="line"
                :labels="data.series.labels"
                :long-labels="data.series.long"
                :series="visitSeries"
                :height="280"
            />
            <EmptyState
                v-else
                title="No visits counted for these dates"
                description="Visits appear here once people who said yes to statistics look at the website."
            />
        </Panel>

        <template v-if="any">
            <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
                <Panel
                    title="How people found the website"
                    description="Share of visits."
                >
                    <MeterList
                        :items="shares(data.channels)"
                        unit="percent"
                        :max="100"
                    />
                    <template v-if="data.referrers.length">
                        <h3 class="mt-6 mb-3 font-semibold">
                            Websites that sent visitors
                        </h3>
                        <MeterList
                            :items="
                                data.referrers.slice(0, 8).map((r) => ({
                                    key: r.key,
                                    label: r.label,
                                    value: r.visits,
                                    hint: r.group,
                                }))
                            "
                            :slot="3"
                        />
                    </template>
                </Panel>

                <Panel
                    title="Phone, computer or tablet"
                    description="What visitors used to look at the website."
                >
                    <DoughnutChart
                        title="Visits by device"
                        :parts="devices"
                        total-label="visits"
                    />
                    <div class="mt-6 space-y-6">
                        <div>
                            <h3 class="mb-3 font-semibold">Systems</h3>
                            <MeterList
                                :items="shares(data.systems, 5)"
                                unit="percent"
                                :max="100"
                                :slot="3"
                            />
                        </div>
                        <div>
                            <h3 class="mb-3 font-semibold">Browsers</h3>
                            <MeterList
                                :items="shares(data.browsers, 5)"
                                unit="percent"
                                :max="100"
                                :slot="3"
                            />
                        </div>
                    </div>
                </Panel>
            </div>

            <Panel
                title="Where visitors were"
                description="Roughly, by town. Exact locations are never collected."
            >
                <div
                    class="grid gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]"
                >
                    <VisitorMap
                        v-if="mapped"
                        :towns="data.cities"
                        label="Map of the towns visitors were in"
                    />
                    <div class="space-y-6">
                        <div>
                            <h3 class="mb-3 font-semibold">Countries</h3>
                            <MeterList
                                :items="shares(data.countries, 6)"
                                unit="percent"
                                :max="100"
                            />
                        </div>
                        <div v-if="towns.length">
                            <h3 class="mb-3 font-semibold">Towns</h3>
                            <MeterList :items="towns" />
                        </div>
                    </div>
                </div>
                <template v-if="!data.geoip" #footer>
                    <p class="text-sm text-muted-foreground">
                        New visits won't show a town until the location database
                        is added.
                        <Link
                            v-if="geoipSettingsUrl"
                            :href="`${geoipSettingsUrl}#visitors`"
                            class="font-medium text-primary underline underline-offset-4"
                        >
                            Add it in Settings
                        </Link>
                    </p>
                </template>
            </Panel>

            <Panel
                title="When people visit"
                :description="peakText ?? undefined"
            >
                <HeatmapGrid
                    title="Visits by day and hour"
                    :days="data.heatmap.days"
                    :hours="data.heatmap.hours"
                    :values="data.heatmap.values"
                    :max="data.heatmap.max"
                    summary="New listings and price changes get seen most if they go up just before the busy times."
                />
                <h3 class="mt-8 mb-3 font-semibold">
                    Average visits on each day of the week
                </h3>
                <TrendChart
                    title="Average visits on each day of the week"
                    :labels="data.weekdays.map((w) => w.label.slice(0, 3))"
                    :long-labels="data.weekdays.map((w) => w.label)"
                    :series="weekdaySeries"
                    :height="200"
                />
            </Panel>

            <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
                <Panel
                    title="Most visited pages"
                    :description="
                        data.engagement.perPage
                            ? `People spend about ${formatValue(data.engagement.perPage, 'seconds')} on each page.`
                            : undefined
                    "
                    flush
                >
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
                                        Page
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
                                        Visitors
                                    </th>
                                    <th
                                        scope="col"
                                        class="py-2.5 pr-5 pl-3 text-right font-medium sm:pr-6"
                                    >
                                        Time
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="row in data.pages"
                                    :key="row.path"
                                    class="border-b border-border/60 last:border-0"
                                >
                                    <th
                                        scope="row"
                                        class="px-5 py-2.5 text-left font-normal sm:px-6"
                                    >
                                        <span class="font-medium">{{
                                            row.label
                                        }}</span>
                                    </th>
                                    <td class="px-3 py-2.5 text-right">
                                        {{ count(row.views) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right">
                                        {{ count(row.visitors) }}
                                    </td>
                                    <td
                                        class="py-2.5 pr-5 pl-3 text-right whitespace-nowrap sm:pr-6"
                                    >
                                        {{
                                            row.avgSeconds
                                                ? formatValue(
                                                      row.avgSeconds,
                                                      'seconds',
                                                  )
                                                : 'None yet'
                                        }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Panel>

                <div class="space-y-6">
                    <Panel
                        title="Where visits start"
                        description="The first page people see."
                    >
                        <MeterList
                            :items="shares(data.landing, 6)"
                            unit="percent"
                            :max="100"
                        />
                    </Panel>
                    <Panel
                        v-if="data.leastPages.length"
                        title="Least visited listings"
                        description="Homes, rooms and area guides. Worth a better photo or a clearer first line."
                    >
                        <MeterList
                            :items="
                                data.leastPages.map((p) => ({
                                    key: p.path,
                                    label: p.label,
                                    value: p.views,
                                }))
                            "
                            :slot="2"
                        />
                    </Panel>
                </div>
            </div>
        </template>
    </div>
</template>
