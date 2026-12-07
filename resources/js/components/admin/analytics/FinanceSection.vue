<script setup lang="ts">
/* Money: what came in and went out, rent owed, each home's profit, empty rooms and the months ahead. */
import { Link } from '@inertiajs/vue3';
import { CircleCheck } from '@lucide/vue';
import { computed } from 'vue';
import CardRow from '@/components/admin/analytics/CardRow.vue';
import InsightList from '@/components/admin/analytics/InsightList.vue';
import MeterList from '@/components/admin/charts/MeterList.vue';
import TrendChart from '@/components/admin/charts/TrendChart.vue';
import Panel from '@/components/admin/Panel.vue';
import { hasValues, percent, pounds } from '@/lib/analytics';
import type { Series } from '@/lib/chart';
import { plural } from '@/lib/format';
import type { AnalyticsFilters, FinanceData, Insight } from '@/types/analytics';

const props = defineProps<{
    data: FinanceData;
    filters: AnalyticsFilters;
    insights: Insight[];
}>();

const months = computed(() => props.data.months);
const inOut = computed<Series[]>(() => [
    {
        key: 'in',
        label: 'Money in',
        values: months.value.map((m) => m.rent + m.stays),
        slot: 1,
    },
    {
        key: 'out',
        label: 'Costs',
        values: months.value.map((m) => m.costs),
        slot: 2,
    },
]);
const net = computed<Series[]>(() => [
    {
        key: 'net',
        label: 'Left after costs',
        values: months.value.map((m) => m.net),
        slot: 1,
    },
]);

const forecast = computed<Series[]>(() => {
    const f = props.data.forecast.months;
    const all: Series[] = [
        {
            key: 'rent',
            label: 'Rent from current tenancies',
            values: f.map((m) => m.rent),
            slot: 1,
        },
        {
            key: 'stays',
            label: 'Short stays already booked',
            values: f.map((m) => m.stays),
            slot: 3,
        },
        {
            key: 'possible',
            label: 'If the empty rooms are let',
            values: f.map((m) => m.possible),
            slot: 2,
        },
    ];

    return all.filter((s, i) => i === 0 || hasValues(s.values));
});

const units = computed(() =>
    props.data.occupancy.units.map((u) => ({
        key: u.name,
        label: u.name,
        value: u.rate ?? 0,
        hint: u.emptyDays
            ? `${plural(u.emptyDays, 'empty day')}, about ${pounds(u.lostRent)} rent missed`
            : 'Let the whole time',
    })),
);

const nights = computed(() => props.data.occupancy.nights);
const lets = computed(() => [props.data.lets.long, props.data.lets.short]);
</script>

<template>
    <div class="space-y-6">
        <Panel v-if="insights.length" title="In short">
            <InsightList :insights="insights" />
        </Panel>

        <CardRow :cards="data.cards" :compared-with="filters.comparedWith" />

        <Panel
            title="Money in and costs, month by month"
            description="Money in is rent and short-stay payments received. Costs are the bills and repairs paid."
        >
            <TrendChart
                title="Money in and costs, month by month"
                :labels="months.map((m) => m.label)"
                :long-labels="months.map((m) => m.long)"
                :series="inOut"
                unit="money"
                :height="280"
            />
            <h3 class="mt-8 mb-3 font-semibold">Left after costs</h3>
            <TrendChart
                title="Left after costs, month by month"
                type="line"
                :labels="months.map((m) => m.label)"
                :long-labels="months.map((m) => m.long)"
                :series="net"
                unit="money"
                :height="200"
                summary="Before mortgage payments and tax."
            />
        </Panel>

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            <Panel title="Rent owed">
                <ul
                    v-if="data.arrears.list.length"
                    class="divide-y divide-border"
                >
                    <li
                        v-for="row in data.arrears.list"
                        :key="row.url"
                        class="flex flex-wrap items-center justify-between gap-2 py-2.5"
                    >
                        <span class="min-w-0">
                            <Link
                                :href="row.url"
                                class="font-medium underline-offset-4 hover:underline"
                                >{{ row.name }}</Link
                            >
                            <span class="block text-sm text-muted-foreground">
                                {{ row.place
                                }}<template v-if="row.daysOverdue"
                                    >,
                                    {{ plural(row.daysOverdue, 'day') }}
                                    late</template
                                >
                            </span>
                        </span>
                        <span class="tabular font-semibold text-bad">{{
                            row.balanceLabel
                        }}</span>
                    </li>
                </ul>
                <p v-else class="flex items-start gap-2 font-medium text-good">
                    <CircleCheck
                        class="mt-0.5 size-5 shrink-0"
                        aria-hidden="true"
                    />
                    Nobody owes any rent today.
                </p>
                <template #footer>
                    <p class="text-sm text-muted-foreground">
                        {{ percent(data.collection.rate) }} of the rent due in
                        these dates has been paid:
                        {{ pounds(data.collection.paid) }} of
                        {{ pounds(data.collection.due) }}.
                    </p>
                </template>
            </Panel>

            <Panel title="Costs by type">
                <MeterList
                    :items="
                        data.categories.map((c) => ({
                            key: c.key,
                            label: c.label,
                            value: c.amount,
                            hint: `${Math.round(c.share)}% of costs`,
                        }))
                    "
                    unit="money"
                    :slot="2"
                    empty="No costs recorded for these dates."
                />
            </Panel>
        </div>

        <Panel
            title="Each home"
            description="Money in, costs and what's left, for these dates."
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
                                Home
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Money in
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Costs
                            </th>
                            <th
                                scope="col"
                                class="px-3 py-2.5 text-right font-medium"
                            >
                                Left
                            </th>
                            <th
                                scope="col"
                                class="py-2.5 pr-5 pl-3 text-right font-medium sm:pr-6"
                            >
                                Let
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="home in data.byHome"
                            :key="home.id"
                            class="border-b border-border/60 last:border-0"
                        >
                            <th
                                scope="row"
                                class="px-5 py-2.5 text-left font-medium sm:px-6"
                            >
                                {{ home.name }}
                            </th>
                            <td class="px-3 py-2.5 text-right">
                                {{ pounds(home.income) }}
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                {{ pounds(home.costs) }}
                            </td>
                            <td
                                class="px-3 py-2.5 text-right font-semibold"
                                :class="home.net < 0 ? 'text-bad' : ''"
                            >
                                {{ pounds(home.net) }}
                            </td>
                            <td class="py-2.5 pr-5 pl-3 text-right sm:pr-6">
                                {{
                                    home.occupancy === null
                                        ? 'Not let'
                                        : percent(home.occupancy)
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Panel>

        <Panel
            title="Rooms and homes let"
            :description="`Let ${percent(data.occupancy.rate)} of the time. Empty days cost about ${pounds(data.occupancy.lostRent)} in rent.`"
        >
            <MeterList :items="units" unit="percent" :max="100" :slot="1" />
            <p
                v-if="
                    nights.available && (nights.booked || data.lets.short.units)
                "
                class="mt-5 text-muted-foreground"
            >
                Short stays: {{ plural(nights.booked, 'night') }} booked out of
                {{ nights.available }} ({{ percent(nights.rate) }})<template
                    v-if="nights.nightly"
                    >, about {{ pounds(nights.nightly) }} a night</template
                >.
            </p>
        </Panel>

        <Panel
            title="The next six months"
            :description="`About ${pounds(data.forecast.expected)} expected from current tenancies and booked stays${data.forecast.possible ? `, and up to ${pounds(data.forecast.possible)} more if the empty rooms are let` : ''}.`"
        >
            <TrendChart
                title="Money expected over the next six months"
                :labels="data.forecast.months.map((m) => m.label)"
                :long-labels="data.forecast.months.map((m) => m.long)"
                :series="forecast"
                unit="money"
                stacked
                :height="240"
                summary="A guide only: it assumes everyone pays on time and nobody moves out early."
            />
        </Panel>

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            <Panel
                title="Monthly lets and short stays"
                description="For these dates."
            >
                <div class="grid gap-4 sm:grid-cols-2">
                    <dl
                        v-for="(kind, i) in lets"
                        :key="kind.label"
                        class="space-y-3 rounded-xl border border-border p-4"
                    >
                        <div>
                            <dt class="sr-only">Kind</dt>
                            <dd class="font-semibold">{{ kind.label }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-muted-foreground">
                                Money in
                            </dt>
                            <dd class="tabular text-lg font-semibold">
                                {{ pounds(kind.income) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-muted-foreground">Let</dt>
                            <dd class="tabular font-semibold">
                                {{ percent(kind.occupancy) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-muted-foreground">
                                Each month, for each
                                {{ i === 0 ? 'room or home' : 'home' }}
                            </dt>
                            <dd class="tabular font-semibold">
                                {{
                                    kind.perUnitMonth === null
                                        ? 'None yet'
                                        : pounds(kind.perUnitMonth)
                                }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </Panel>

            <Panel title="Year by year" flush>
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
                                    Year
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
                                    Short stays
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2.5 text-right font-medium"
                                >
                                    Costs
                                </th>
                                <th
                                    scope="col"
                                    class="py-2.5 pr-5 pl-3 text-right font-medium sm:pr-6"
                                >
                                    Left
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="year in data.years"
                                :key="year.label"
                                class="border-b border-border/60 last:border-0"
                            >
                                <th
                                    scope="row"
                                    class="px-5 py-2.5 text-left font-medium sm:px-6"
                                >
                                    {{ year.label }}
                                </th>
                                <td class="px-3 py-2.5 text-right">
                                    {{ pounds(year.rent) }}
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    {{ pounds(year.stays) }}
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    {{ pounds(year.costs) }}
                                </td>
                                <td
                                    class="py-2.5 pr-5 pl-3 text-right font-semibold sm:pr-6"
                                >
                                    {{ pounds(year.net) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <template #footer>
                    <p class="text-sm text-muted-foreground">
                        Calendar years, January to December, with this year so
                        far. The Money page shows tax years for your accountant.
                    </p>
                </template>
            </Panel>
        </div>
    </div>
</template>
