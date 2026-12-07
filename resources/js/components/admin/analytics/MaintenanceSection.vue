<script setup lang="ts">
/* Repairs and complaints: how many, how quickly they were sorted, the usual problems, contractors and costs. */
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import CardRow from '@/components/admin/analytics/CardRow.vue';
import InsightList from '@/components/admin/analytics/InsightList.vue';
import MeterList from '@/components/admin/charts/MeterList.vue';
import TrendChart from '@/components/admin/charts/TrendChart.vue';
import Panel from '@/components/admin/Panel.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { hours, percent, pounds } from '@/lib/analytics';
import type { Series } from '@/lib/chart';
import { plural } from '@/lib/format';
import type {
    AnalyticsFilters,
    Insight,
    MaintenanceData,
} from '@/types/analytics';

const props = defineProps<{
    data: MaintenanceData;
    filters: AnalyticsFilters;
    insights: Insight[];
}>();

const trend = computed<Series[]>(() => [
    {
        key: 'reported',
        label: 'Reported',
        values: props.data.trend.reported,
        slot: 1,
    },
    {
        key: 'fixed',
        label: 'Finished',
        values: props.data.trend.fixed,
        slot: 3,
    },
]);

/*
 * Repair costs per home. Each home keeps the same colour; past five homes the
 * smallest are added together as "Other homes" rather than inventing colours.
 */
const costSeries = computed<Series[]>(() => {
    const homes = props.data.costs?.homes ?? [];

    if (homes.length <= 5) {
        return homes.map((h, i) => ({
            key: String(h.id),
            label: h.name,
            values: h.months,
            slot: i + 1,
        }));
    }

    const biggest = [...homes].sort((a, b) => b.total - a.total).slice(0, 4);
    const kept = homes.filter((h) => biggest.includes(h));
    const rest = homes.filter((h) => !biggest.includes(h));

    return [
        ...kept.map((h, i) => ({
            key: String(h.id),
            label: h.name,
            values: h.months,
            slot: i + 1,
        })),
        {
            key: 'other',
            label: 'Other homes',
            values: (props.data.costs?.labels ?? []).map((_, m) =>
                rest.reduce((sum, h) => sum + (h.months[m] ?? 0), 0),
            ),
            slot: 5,
        },
    ];
});

/*
 * A home's costs for each year, oldest first, in the same order as the
 * column headings ("2024", "2025", "2026 so far"). The figures are stored
 * under the plain year, so they're matched by position, not by heading.
 */
const yearCosts = (years: Record<string, number>) =>
    Object.keys(years)
        .sort()
        .map((key) => years[key]);

const days = (n: number | null) =>
    n === null
        ? 'None yet'
        : `${Math.round(n * 10) / 10} ${n === 1 ? 'day' : 'days'}`;
</script>

<template>
    <div class="space-y-6">
        <Panel v-if="insights.length" title="In short">
            <InsightList :insights="insights" />
        </Panel>

        <CardRow :cards="data.cards" :compared-with="filters.comparedWith" />

        <Panel title="Reported and finished">
            <TrendChart
                title="Repairs and complaints reported and finished"
                :labels="data.trend.labels"
                :long-labels="data.trend.long"
                :series="trend"
                :height="240"
            />
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div
                    v-for="kind in data.kinds"
                    :key="kind.key"
                    class="rounded-xl border border-border p-4"
                >
                    <dt class="font-semibold">
                        {{ kind.key === 'repair' ? 'Repairs' : 'Complaints' }}
                    </dt>
                    <dd class="mt-1 text-muted-foreground">
                        {{ kind.reported }} reported, {{ kind.fixed }} finished,
                        {{ kind.open }} still open
                    </dd>
                </div>
            </dl>
        </Panel>

        <Panel
            v-if="data.priorities.length"
            title="How quickly, by priority"
            description="The targets are set in Settings."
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
                                Priority
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Reply within
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Reported
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Average reply
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Average fix
                            </th>
                            <th
                                scope="col"
                                class="py-2.5 pr-5 pl-3 text-right font-medium sm:pr-6"
                            >
                                On time
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="row in data.priorities"
                            :key="row.key"
                            class="border-b border-border/60 last:border-0"
                        >
                            <th
                                scope="row"
                                class="px-5 py-2.5 text-left font-medium sm:px-6"
                            >
                                {{ row.label }}
                            </th>
                            <td
                                class="px-3 py-2.5 text-right whitespace-nowrap"
                            >
                                {{ hours(row.target) }}
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                {{ row.reported }}
                            </td>
                            <td
                                class="px-3 py-2.5 text-right whitespace-nowrap"
                            >
                                {{ hours(row.response) }}
                            </td>
                            <td
                                class="px-3 py-2.5 text-right whitespace-nowrap"
                            >
                                {{ days(row.fix) }}
                            </td>
                            <td class="py-2.5 pr-5 pl-3 text-right sm:pr-6">
                                {{ percent(row.onTime) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Panel>

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            <Panel title="Most common problems">
                <MeterList
                    :items="
                        data.categories.map((c) => ({
                            key: c.key,
                            label: c.label,
                            value: c.count,
                            hint: [
                                c.kind === 'complaint' ? 'Complaint' : 'Repair',
                                c.cost ? `${pounds(c.cost)} spent` : null,
                            ]
                                .filter(Boolean)
                                .join(', '),
                        }))
                    "
                    empty="Nothing reported in these dates."
                />
            </Panel>

            <Panel
                title="Waiting longest"
                description="Open repairs and complaints, oldest first."
            >
                <ul v-if="data.oldest.length" class="divide-y divide-border">
                    <li
                        v-for="issue in data.oldest"
                        :key="issue.url"
                        class="flex flex-wrap items-center justify-between gap-2 py-2.5"
                    >
                        <span class="min-w-0">
                            <Link
                                :href="issue.url"
                                class="font-medium underline-offset-4 hover:underline"
                                >{{ issue.title }}</Link
                            >
                            <span class="block text-sm text-muted-foreground">
                                {{
                                    [
                                        issue.home,
                                        issue.priority,
                                        `open ${plural(issue.days, 'day')}`,
                                    ]
                                        .filter(Boolean)
                                        .join(', ')
                                }}
                            </span>
                        </span>
                        <StatusBadge
                            v-if="issue.late"
                            label="Late"
                            tone="bad"
                        />
                    </li>
                </ul>
                <p v-else class="text-muted-foreground">Nothing is waiting.</p>
            </Panel>
        </div>

        <Panel v-if="data.contractors.length" title="Contractors" flush>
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
                                Who
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Jobs
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Finished
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Average fix
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Replied on time
                            </th>
                            <th
                                v-if="data.costs"
                                scope="col"
                                class="py-2.5 pr-5 pl-3 text-right font-medium sm:pr-6"
                            >
                                Paid
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="c in data.contractors"
                            :key="c.id"
                            class="border-b border-border/60 last:border-0"
                        >
                            <th
                                scope="row"
                                class="px-5 py-2.5 text-left font-normal sm:px-6"
                            >
                                <Link
                                    v-if="c.url"
                                    :href="c.url"
                                    class="font-medium underline-offset-4 hover:underline"
                                    >{{ c.name }}</Link
                                >
                                <span v-else class="font-medium">{{
                                    c.name
                                }}</span>
                                <span
                                    v-if="c.trade"
                                    class="block text-xs text-muted-foreground"
                                    >{{ c.trade }}</span
                                >
                            </th>
                            <td class="px-3 py-2.5 text-right">{{ c.jobs }}</td>
                            <td class="px-3 py-2.5 text-right">
                                {{ c.finished }}
                            </td>
                            <td
                                class="px-3 py-2.5 text-right whitespace-nowrap"
                            >
                                {{ days(c.fixDays) }}
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                {{ percent(c.onTime) }}
                            </td>
                            <td
                                v-if="data.costs"
                                class="py-2.5 pr-5 pl-3 text-right sm:pr-6"
                            >
                                {{ c.spend === null ? '' : pounds(c.spend) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Panel>

        <Panel
            v-if="data.costs && data.costs.homes.length"
            title="Repair costs for each home"
            description="The last 12 months."
        >
            <TrendChart
                title="Repair costs for each home, month by month"
                :labels="data.costs.labels"
                :long-labels="data.costs.long"
                :series="costSeries"
                unit="money"
                stacked
                :height="260"
            />
            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                <div class="overflow-x-auto">
                    <table class="tabular w-full text-sm">
                        <caption
                            class="mb-2 text-left font-semibold text-foreground"
                        >
                            Each year
                        </caption>
                        <thead>
                            <tr
                                class="border-b border-border text-left text-muted-foreground"
                            >
                                <th scope="col" class="py-2 pr-3 font-medium">
                                    Home
                                </th>
                                <th
                                    v-for="year in data.costs.years"
                                    :key="year"
                                    scope="col"
                                    class="px-3 py-2 text-right font-medium"
                                >
                                    {{ year }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="home in data.costs.homes"
                                :key="home.id"
                                class="border-b border-border/60 last:border-0"
                            >
                                <th
                                    scope="row"
                                    class="py-2 pr-3 text-left font-medium"
                                >
                                    {{ home.name }}
                                </th>
                                <td
                                    v-for="(year, i) in data.costs.years"
                                    :key="year"
                                    class="px-3 py-2 text-right"
                                >
                                    {{ pounds(yearCosts(home.years)[i] ?? 0) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div>
                    <h3 class="mb-3 font-semibold">By type of work</h3>
                    <MeterList
                        :items="
                            data.costs.byCategory.map((c) => ({
                                key: c.label,
                                label: c.label,
                                value: c.amount,
                            }))
                        "
                        unit="money"
                        :slot="2"
                    />
                </div>
            </div>
        </Panel>
    </div>
</template>
