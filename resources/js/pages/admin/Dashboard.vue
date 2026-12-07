<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BedDouble,
    CalendarClock,
    CircleCheck,
    FileBadge,
    Inbox,
    ListChecks,
    MessageSquareText,
    PoundSterling,
    Truck,
    Wrench,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';
import TrendChart from '@/components/admin/charts/TrendChart.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import StatCard from '@/components/admin/StatCard.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';
import { useCan } from '@/composables/useCan';
import { date as formatDate, money, plural, relative } from '@/lib/format';
import { index as bookingsIndex } from '@/routes/admin/bookings';
import { index as complianceIndex } from '@/routes/admin/compliance';
import { index as issuesIndex } from '@/routes/admin/issues';
import { index as messagesIndex } from '@/routes/admin/messages';
import { index as moneyIndex } from '@/routes/admin/money';
import { index as propertiesIndex } from '@/routes/admin/properties';
import { edit as settingsEdit } from '@/routes/admin/settings';

type DigestItem = { text: string; url: string; kind: string };

const props = defineProps<{
    greeting: string;
    date: string;
    digest: {
        sections: Partial<
            Record<'needs_you' | 'today' | 'coming_up', DigestItem[]>
        >;
        count: number;
    };
    stats: {
        occupancy: {
            roomsLet: number;
            rooms: number;
            homesLet: number;
            homes: number;
        };
        repairs: { open: number; urgent: number; complaints: number };
        messages: number;
        certificates: {
            ok: number;
            due_soon: number;
            overdue: number;
            missing: number;
        };
        stays: {
            next: {
                date: string;
                home: string | null;
                guest: string | null;
                url: string;
            } | null;
            nightsThisMonth: number;
        };
    };
    chart:
        | {
              month: string;
              label: string;
              long: string;
              income: number;
              costs: number;
          }[]
        | null;
    arrears: {
        id: number;
        name: string | null;
        place: string;
        balance: number;
        balanceLabel: string;
        days: number;
        url: string;
    }[];
    activity: {
        id: number;
        action: string;
        description: string;
        who: string | null;
        at: string | null;
    }[];
    automation: Record<string, string | null>;
}>();

const can = useCan();

const sections = computed(() =>
    (
        [
            { key: 'needs_you', title: 'Needs you' },
            { key: 'today', title: 'Today' },
            { key: 'coming_up', title: 'Coming up' },
        ] as const
    )
        .map((section) => ({
            ...section,
            items: props.digest.sections[section.key] ?? [],
        }))
        .filter((section) => section.items.length > 0),
);

const icons: Record<string, Component> = {
    repair: Wrench,
    message: MessageSquareText,
    rent: PoundSterling,
    certificate: FileBadge,
    viewing: CalendarClock,
    booking: BedDouble,
    enquiry: Inbox,
    task: ListChecks,
    moving: Truck,
};

const headline = computed(() => {
    const needs = props.digest.sections.needs_you?.length ?? 0;

    if (needs > 0) {
        return `${plural(needs, 'thing needs', 'things need')} you today.`;
    }

    return props.digest.count > 0
        ? 'Nothing urgent. Here is the day ahead.'
        : 'Nothing needs you right now.';
});

const spokenList = computed(() =>
    [
        headline.value,
        ...sections.value.flatMap((s) => [
            `${s.title}.`,
            ...s.items.map((item) => item.text),
        ]),
    ].join(' '),
);

const certificateProblems = computed(
    () => props.stats.certificates.overdue + props.stats.certificates.missing,
);
const certificateHint = computed(() => {
    const c = props.stats.certificates;
    const parts = [
        c.overdue ? `${c.overdue} run out` : '',
        c.missing ? `${c.missing} not recorded` : '',
        c.due_soon ? `${c.due_soon} due soon` : '',
    ].filter(Boolean);

    return parts.length
        ? parts.join(', ')
        : 'Gas, electrics and energy certificates';
});

const chartSeries = computed(() =>
    props.chart
        ? [
              {
                  key: 'income',
                  label: 'Money in',
                  values: props.chart.map((m) => m.income),
                  slot: 1,
              },
              {
                  key: 'costs',
                  label: 'Costs',
                  values: props.chart.map((m) => m.costs),
                  slot: 2,
              },
          ]
        : [],
);
const chartSummary = computed(() => {
    if (!props.chart) {
        return '';
    }

    const income = props.chart.reduce((sum, m) => sum + m.income, 0);
    const costs = props.chart.reduce((sum, m) => sum + m.costs, 0);

    const pounds = (pence: number) => money(Math.round(pence / 100) * 100);

    return `Over these 12 months, ${pounds(income)} came in and ${pounds(costs)} went on costs, leaving ${pounds(income - costs)}.`;
});

/** Reminders and texts rely on the automatic jobs; warn if they have stopped. */
const jobsStale = computed(() => {
    const last = props.automation.last_run;

    return !last || Date.now() - new Date(last).getTime() > 26 * 60 * 60 * 1000;
});
</script>

<template>
    <PageHeader :title="greeting" :description="date" head-title="Dashboard">
        <template #actions>
            <ReadAloudButton :text="spokenList" label="Read my day aloud" />
        </template>
    </PageHeader>

    <div class="space-y-6">
        <div
            class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-5"
        >
            <StatCard
                label="Rooms let"
                :value="`${stats.occupancy.roomsLet} of ${stats.occupancy.rooms}`"
                :hint="
                    stats.occupancy.homes
                        ? `Whole homes: ${stats.occupancy.homesLet} of ${stats.occupancy.homes} let`
                        : null
                "
                :href="can('manage properties') ? propertiesIndex.url() : null"
            />
            <StatCard
                label="Open repairs"
                :value="stats.repairs.open"
                :hint="
                    [
                        stats.repairs.urgent
                            ? `${stats.repairs.urgent} urgent`
                            : 'None urgent',
                        stats.repairs.complaints
                            ? plural(stats.repairs.complaints, 'complaint')
                            : '',
                    ]
                        .filter(Boolean)
                        .join(', ')
                "
                :tone="stats.repairs.urgent ? 'alert' : 'default'"
                :href="can('manage repairs') ? issuesIndex.url() : null"
            />
            <StatCard
                label="New messages"
                :value="stats.messages"
                :hint="stats.messages ? 'Waiting for a reply' : 'All read'"
                :href="can('manage messages') ? messagesIndex.url() : null"
            />
            <StatCard
                label="Certificates"
                :value="
                    certificateProblems
                        ? `${certificateProblems} to sort`
                        : 'All in date'
                "
                :hint="certificateHint"
                :tone="certificateProblems ? 'alert' : 'default'"
                :href="can('manage properties') ? complianceIndex.url() : null"
            />
            <StatCard
                label="Short stays"
                :value="plural(stats.stays.nightsThisMonth, 'night')"
                :hint="
                    stats.stays.next
                        ? `This month. Next guest ${formatDate(stats.stays.next.date, 'shortWeekday')}`
                        : 'This month. No more stays booked yet'
                "
                :href="can('manage bookings') ? bookingsIndex.url() : null"
            />
        </div>

        <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
            <Panel title="What needs doing" class="lg:col-span-2">
                <p class="text-lg font-medium">{{ headline }}</p>
                <div v-if="sections.length" class="mt-5 space-y-6">
                    <section
                        v-for="section in sections"
                        :key="section.key"
                        :aria-labelledby="`digest-${section.key}`"
                    >
                        <h3
                            :id="`digest-${section.key}`"
                            class="flex items-center gap-2 font-semibold"
                        >
                            {{ section.title }}
                            <span
                                class="rounded-full bg-muted px-2 text-sm font-medium text-muted-foreground"
                                >{{ section.items.length }}</span
                            >
                        </h3>
                        <ul class="mt-2 divide-y divide-border">
                            <li v-for="(item, i) in section.items" :key="i">
                                <Link
                                    :href="item.url"
                                    class="group flex min-h-12 items-start gap-3 py-3 hover:text-primary"
                                >
                                    <component
                                        :is="icons[item.kind] ?? CircleCheck"
                                        class="mt-0.5 size-5 shrink-0"
                                        :class="
                                            section.key === 'needs_you'
                                                ? 'text-bad'
                                                : 'text-gold-700 dark:text-gold-400'
                                        "
                                        aria-hidden="true"
                                    />
                                    <span
                                        class="underline-offset-4 group-hover:underline"
                                        >{{ item.text }}</span
                                    >
                                </Link>
                            </li>
                        </ul>
                    </section>
                </div>
                <p v-else class="mt-2 text-muted-foreground">
                    New repairs, messages, rent that's late and certificates
                    running out will show up here.
                </p>
            </Panel>

            <Panel v-if="can('view money')" title="Rent owed">
                <template v-if="arrears.length" #actions>
                    <Link
                        :href="moneyIndex.url()"
                        class="text-sm font-medium text-primary underline underline-offset-4"
                    >
                        All money
                    </Link>
                </template>
                <ul v-if="arrears.length" class="divide-y divide-border">
                    <li v-for="row in arrears" :key="row.id">
                        <Link
                            :href="row.url"
                            class="flex items-start justify-between gap-3 py-3 hover:text-primary"
                        >
                            <span>
                                <span class="block font-medium">{{
                                    row.name ?? 'Tenant'
                                }}</span>
                                <span
                                    class="block text-sm text-muted-foreground"
                                >
                                    {{ row.place
                                    }}<template v-if="row.days"
                                        >,
                                        {{ plural(row.days, 'day') }}
                                        late</template
                                    >
                                </span>
                            </span>
                            <span class="font-semibold text-bad">{{
                                row.balanceLabel
                            }}</span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="flex items-center gap-2 font-medium text-good">
                    <CircleCheck class="size-5" aria-hidden="true" /> Everyone
                    is up to date.
                </p>
            </Panel>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <Panel
                v-if="chart"
                title="Money in and costs"
                description="Rent and payments received, and costs paid, month by month."
                class="lg:col-span-2"
            >
                <TrendChart
                    title="Money in and costs over the last 12 months"
                    :labels="chart.map((m) => m.label)"
                    :long-labels="chart.map((m) => m.long)"
                    :series="chartSeries"
                    unit="money"
                    :summary="chartSummary"
                />
            </Panel>

            <Panel
                title="Recent activity"
                :class="chart ? '' : 'lg:col-span-3'"
            >
                <ol v-if="activity.length" class="space-y-4">
                    <li v-for="item in activity" :key="item.id">
                        <p>{{ item.description }}</p>
                        <p class="text-sm text-muted-foreground">
                            <template v-if="item.who">{{ item.who }}, </template
                            >{{ relative(item.at) }}
                        </p>
                    </li>
                </ol>
                <p v-else class="text-muted-foreground">
                    Changes you and others make will be listed here.
                </p>
            </Panel>
        </div>

        <p
            v-if="jobsStale && can('manage settings')"
            class="rounded-xl border border-warn/30 bg-warn-soft px-5 py-4 text-warn"
            role="note"
        >
            Reminders and automatic jobs
            <template v-if="automation.last_run"
                >last ran {{ relative(automation.last_run) }}</template
            >
            <template v-else>haven't run yet</template>.
            <Link
                :href="settingsEdit.url()"
                class="font-semibold underline underline-offset-4"
                >Check the automatic jobs in Settings</Link
            >.
        </p>
    </div>
</template>
