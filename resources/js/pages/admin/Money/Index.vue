<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CircleCheck, Download, Info } from '@lucide/vue';
import { computed } from 'vue';
import MeterList from '@/components/admin/charts/MeterList.vue';
import TrendChart from '@/components/admin/charts/TrendChart.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import RecordPaymentDialog from '@/components/admin/RecordPaymentDialog.vue';
import StatCard from '@/components/admin/StatCard.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { date, money, plural, poundsInput } from '@/lib/format';
import type { Tone } from '@/lib/ui';
import { guide } from '@/routes/admin';
import { index as expensesIndex } from '@/routes/admin/expenses';
import { exportMethod, index } from '@/routes/admin/money';
import type { ContactOption, HomeOption, Option, TenancyOption } from '@/types';

const props = defineProps<{
    year: { label: string; long: string; returnDue: string };
    years: string[];
    summary: {
        income: number;
        rent: number;
        stays: number;
        costs: number;
        finance: number;
        profit: number;
    };
    months: { label: string; income: number; costs: number; future: boolean }[];
    quarters: {
        number: number;
        label: string;
        due: string;
        income: number;
        costs: number;
        state: 'past' | 'due' | 'current' | 'future';
    }[];
    byCategory: {
        category: string;
        label: string;
        mtd: string;
        total: number;
        count: number;
    }[];
    byHome: { name: string; income: number; costs: number; profit: number }[];
    arrears: {
        id: number;
        name: string;
        place: string;
        balance: number;
        balanceLabel: string;
        daysOverdue: number;
        monthsBehind: number;
        url: string;
    }[];
    recentPayments: {
        id: number;
        paidOn: string;
        who: string;
        place: string | null;
        amount: string;
        method: string;
        reference: string | null;
        note: string | null;
    }[];
    unpaidBills: {
        id: number;
        description: string;
        supplier: string | null;
        property: string | null;
        amount: string;
        dueOn: string | null;
        overdue: boolean;
    }[];
    tenancies: TenancyOption[];
    bookings: { id: number; label: string }[];
    homes: HomeOption[];
    contacts: ContactOption[];
    options: {
        paymentMethods: Option[];
        chargeKinds: Option[];
        expenseCategories: Option[];
    };
    mtd: { enabled: boolean; grossLastYear: number };
    stripe: boolean;
    canManage: boolean;
}>();

const shown = computed(() => props.months.filter((m) => !m.future));
const chartSummary = computed(() => {
    const best = [...shown.value].sort((a, b) => b.income - a.income)[0];

    return best && best.income > 0
        ? `${props.year.long}. The most money came in during ${best.label}: ${money(best.income)}.`
        : `${props.year.long}. Nothing recorded yet.`;
});

const quarterState: Record<string, { label: string; tone: Tone }> = {
    past: { label: 'Due date passed', tone: 'neutral' },
    due: { label: 'Ready to send', tone: 'warn' },
    current: { label: 'This quarter', tone: 'brand' },
    future: { label: 'Coming up', tone: 'neutral' },
};

function changeYear(value: string | number | null | undefined): void {
    if (value) {
        router.get(
            index.url({ query: { year: String(value) } }),
            {},
            { preserveScroll: true },
        );
    }
}
</script>

<template>
    <PageHeader
        title="Money"
        :description="`Tax year ${year.long}. The tax return for this year is due by ${date(year.returnDue, 'long')}.`"
    >
        <template #actions>
            <RecordPaymentDialog
                v-if="canManage"
                :tenancies="tenancies"
                :bookings="bookings"
                :methods="options.paymentMethods"
            />
            <Button as-child variant="outline" class="min-h-10">
                <a :href="exportMethod.url({ query: { year: year.label } })"
                    ><Download /> Download for your accountant</a
                >
            </Button>
        </template>
    </PageHeader>

    <div class="space-y-6">
        <div class="max-w-xs">
            <FormSelect
                :model-value="year.label"
                label="Tax year"
                :options="years.map((y) => ({ value: y, label: y }))"
                @update:model-value="changeYear"
            />
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <StatCard
                label="Money in"
                :value="money(summary.income)"
                :hint="
                    summary.stays
                        ? `Rent ${money(summary.rent)}, short stays ${money(summary.stays)}`
                        : 'Rent received'
                "
            />
            <StatCard
                label="Costs"
                :value="money(summary.costs)"
                hint="Repairs, bills, insurance, fees and more"
            />
            <StatCard
                label="Profit before tax"
                :value="money(summary.profit)"
                hint="Money in, less costs"
            />
            <StatCard
                label="Mortgage and loan interest"
                :value="money(summary.finance)"
                hint="Not taken off profit. You get a 20% tax credit instead."
            />
        </div>

        <Panel
            title="Month by month"
            description="Money in and costs paid in each month of the tax year so far."
        >
            <TrendChart
                title="Money in and costs by month"
                :labels="shown.map((m) => m.label)"
                :series="[
                    {
                        key: 'income',
                        label: 'Money in',
                        values: shown.map((m) => m.income),
                        slot: 1,
                    },
                    {
                        key: 'costs',
                        label: 'Costs',
                        values: shown.map((m) => m.costs),
                        slot: 2,
                    },
                ]"
                unit="money"
                :summary="chartSummary"
            />
        </Panel>

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            <Panel title="Rent owed">
                <ul v-if="arrears.length" class="divide-y divide-border">
                    <li
                        v-for="row in arrears"
                        :key="row.id"
                        class="flex flex-wrap items-center justify-between gap-3 py-3"
                    >
                        <Link
                            :href="row.url"
                            class="min-w-0 hover:text-primary"
                        >
                            <span class="block font-medium">{{
                                row.name
                            }}</span>
                            <span class="block text-sm text-muted-foreground">
                                {{ row.place
                                }}<template v-if="row.daysOverdue"
                                    >,
                                    {{ plural(row.daysOverdue, 'day') }}
                                    late</template
                                >
                            </span>
                        </Link>
                        <span class="flex items-center gap-3">
                            <span class="font-semibold text-bad">{{
                                row.balanceLabel
                            }}</span>
                            <RecordPaymentDialog
                                v-if="canManage"
                                :tenancy-id="row.id"
                                :amount="poundsInput(row.balance)"
                                :methods="options.paymentMethods"
                                label="Paid"
                                variant="outline"
                                size="sm"
                            />
                        </span>
                    </li>
                </ul>
                <p v-else class="flex items-center gap-2 font-medium text-good">
                    <CircleCheck class="size-5" aria-hidden="true" /> Everyone
                    is up to date.
                </p>
            </Panel>

            <Panel title="Bills to pay">
                <template #actions>
                    <Link
                        :href="expensesIndex.url({ query: { unpaid: 1 } })"
                        class="text-sm font-medium text-primary underline underline-offset-4"
                    >
                        All spending
                    </Link>
                </template>
                <ul v-if="unpaidBills.length" class="divide-y divide-border">
                    <li
                        v-for="bill in unpaidBills"
                        :key="bill.id"
                        class="flex items-start justify-between gap-3 py-3"
                    >
                        <span>
                            <span class="block font-medium">{{
                                bill.description
                            }}</span>
                            <span class="block text-sm text-muted-foreground">
                                {{
                                    [bill.supplier, bill.property]
                                        .filter(Boolean)
                                        .join(', ')
                                }}
                            </span>
                        </span>
                        <span class="text-right">
                            <span class="block font-semibold">{{
                                bill.amount
                            }}</span>
                            <span
                                v-if="bill.dueOn"
                                class="block text-sm"
                                :class="
                                    bill.overdue
                                        ? 'font-medium text-bad'
                                        : 'text-muted-foreground'
                                "
                            >
                                {{ bill.overdue ? 'Was due' : 'Due' }}
                                {{ date(bill.dueOn, 'day') }}
                            </span>
                        </span>
                    </li>
                </ul>
                <p v-else class="text-muted-foreground">No unpaid bills.</p>
            </Panel>
        </div>

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            <Panel
                title="Each home"
                description="Money in, costs and profit before tax, for this tax year."
            >
                <div v-if="byHome.length" class="overflow-x-auto">
                    <table class="tabular w-full">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-sm text-muted-foreground"
                            >
                                <th scope="col" class="py-2 pr-3 font-medium">
                                    Home
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-right font-medium"
                                >
                                    Money in
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-right font-medium"
                                >
                                    Costs
                                </th>
                                <th
                                    scope="col"
                                    class="py-2 pl-3 text-right font-medium"
                                >
                                    Profit
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in byHome"
                                :key="row.name"
                                class="border-b border-border/60"
                            >
                                <th
                                    scope="row"
                                    class="py-3 pr-3 text-left font-medium"
                                >
                                    {{ row.name }}
                                </th>
                                <td class="px-3 py-3 text-right">
                                    {{ money(row.income) }}
                                </td>
                                <td class="px-3 py-3 text-right">
                                    {{ money(row.costs) }}
                                </td>
                                <td
                                    class="py-3 pl-3 text-right font-semibold"
                                    :class="row.profit < 0 ? 'text-bad' : ''"
                                >
                                    {{ money(row.profit) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="text-muted-foreground">
                    Nothing recorded for this tax year yet.
                </p>
            </Panel>

            <Panel
                title="Costs by type"
                description="Grouped the way the tax return asks for them."
            >
                <MeterList
                    :items="
                        byCategory.map((c) => ({
                            key: c.category,
                            label: c.label,
                            value: c.total,
                            hint: plural(c.count, 'cost'),
                        }))
                    "
                    unit="money"
                    :slot="2"
                    empty="No costs recorded for this tax year yet."
                />
            </Panel>
        </div>

        <Panel title="Making Tax Digital">
            <template v-if="mtd.enabled">
                <p class="text-muted-foreground">
                    Each quarter's update to HMRC, with the figures to send.
                </p>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <li
                        v-for="q in quarters"
                        :key="q.number"
                        class="rounded-xl border border-border p-4"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-semibold">Quarter {{ q.number }}</p>
                            <StatusBadge
                                :label="quarterState[q.state].label"
                                :tone="quarterState[q.state].tone"
                            />
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ q.label }}
                        </p>
                        <dl class="tabular mt-3 space-y-1">
                            <div class="flex justify-between gap-2">
                                <dt>Money in</dt>
                                <dd class="font-medium">
                                    {{ money(q.income) }}
                                </dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt>Costs</dt>
                                <dd class="font-medium">
                                    {{ money(q.costs) }}
                                </dd>
                            </div>
                        </dl>
                        <p class="mt-3 text-sm">
                            Send by {{ date(q.due, 'long') }}
                        </p>
                    </li>
                </ul>
            </template>
            <div v-else class="flex gap-3">
                <Info
                    class="mt-0.5 size-5 shrink-0 text-gold-700 dark:text-gold-400"
                    aria-hidden="true"
                />
                <div class="space-y-2">
                    <p>
                        Landlords whose rent and other business income is over
                        £50,000 a year must send HMRC quarterly updates from 6
                        April 2026. The limit drops to £30,000 from April 2027
                        and £20,000 from April 2028.
                    </p>
                    <p v-if="mtd.grossLastYear" class="font-medium">
                        Money in last tax year: {{ money(mtd.grossLastYear) }}.
                    </p>
                    <p class="text-sm text-muted-foreground">
                        Check with your accountant, then switch on the quarterly
                        view in Settings. More in the
                        <Link
                            :href="guide.url()"
                            class="font-medium text-primary underline underline-offset-4"
                            >landlord guide</Link
                        >.
                    </p>
                </div>
            </div>
        </Panel>

        <Panel title="Latest payments">
            <div v-if="recentPayments.length" class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr
                            class="border-b border-border text-left text-sm text-muted-foreground"
                        >
                            <th scope="col" class="py-2 pr-3 font-medium">
                                Date
                            </th>
                            <th scope="col" class="px-3 py-2 font-medium">
                                From
                            </th>
                            <th scope="col" class="px-3 py-2 font-medium">
                                How
                            </th>
                            <th
                                scope="col"
                                class="py-2 pl-3 text-right font-medium"
                            >
                                Amount
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="p in recentPayments"
                            :key="p.id"
                            class="border-b border-border/60 align-top"
                        >
                            <td class="py-3 pr-3 whitespace-nowrap">
                                {{ date(p.paidOn, 'day') }}
                            </td>
                            <td class="px-3 py-3">
                                <span class="block font-medium">{{
                                    p.who
                                }}</span>
                                <span
                                    v-if="p.place"
                                    class="block text-sm text-muted-foreground"
                                    >{{ p.place }}</span
                                >
                            </td>
                            <td class="px-3 py-3 text-muted-foreground">
                                {{ p.method }}
                            </td>
                            <td
                                class="tabular py-3 pl-3 text-right font-semibold"
                            >
                                {{ p.amount }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p v-else class="text-muted-foreground">
                No payments recorded yet.
            </p>
            <template v-if="stripe" #footer>
                <p class="text-sm text-muted-foreground">
                    To ask for a card payment, make a payment link on the
                    tenant's tenancy page.
                </p>
            </template>
        </Panel>
    </div>
</template>
