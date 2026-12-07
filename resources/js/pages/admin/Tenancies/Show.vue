<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CircleCheck,
    Circle,
    Copy,
    Download,
    ExternalLink,
    FileText,
    Link2,
    Mail,
    MessageSquareText,
    Pencil,
    Phone,
    Plus,
    RefreshCw,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormMoney from '@/components/admin/form/FormMoney.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import RecordPaymentDialog from '@/components/admin/RecordPaymentDialog.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useCan } from '@/composables/useCan';
import { copyText } from '@/lib/clipboard';
import { mailUrl, smsUrl, telUrl } from '@/lib/contact';
import {
    date,
    money as formatMoney,
    plural,
    poundsInput,
    relative,
    today,
} from '@/lib/format';
import { toneFor } from '@/lib/ui';
import {
    store as storeCharge,
    destroy as destroyCharge,
} from '@/routes/admin/charges';
import {
    store as storeRequest,
    destroy as destroyRequest,
} from '@/routes/admin/payment-requests';
import { destroy as destroyPayment } from '@/routes/admin/payments';
import {
    destroy,
    edit,
    portalLink,
    statement as statementCsv,
    update,
} from '@/routes/admin/tenancies';
import { edit as editTenant } from '@/routes/admin/tenants';
import type { Option } from '@/types';

type StatementLine = {
    type: 'charge' | 'payment';
    id: number;
    date: string;
    description: string;
    kind: string;
    charge: number | null;
    payment: number | null;
    future: boolean;
    balance: number;
    chargeLabel: string | null;
    paymentLabel: string | null;
    balanceLabel: string;
};

const props = defineProps<{
    tenancy: {
        id: number;
        tenant_id: number;
        place: string;
        status: string;
        statusLabel: string;
        starts_on: string;
        ends_on: string | null;
        other_tenants: string | null;
        rent_amount: string;
        rent_frequency: 'monthly' | 'weekly';
        rent_due_day: number;
        bills_included: boolean;
        rentLabel: string;
        depositLabel: string | null;
        deposit_scheme: string | null;
        deposit_reference: string | null;
        depositDeadline: string | null;
        depositLate: boolean;
        earliestRentIncrease: string;
        earliestEnd: string | null;
        notice_received_on: string | null;
        portalUrl: string | null;
        isSample: boolean;
        homeUrl: string;
    };
    tenant: {
        id: number;
        name: string;
        firstName: string;
        phone: string | null;
        email: string | null;
        url: string;
    };
    checklist: {
        key: string;
        label: string;
        done: boolean;
        date: string | null;
        due?: string | null;
    }[];
    money: {
        balance: number;
        balanceLabel: string;
        daysOverdue: number;
        monthsBehind: number;
        nextDue: { date: string; amount: string } | null;
        paid: string;
    };
    statement: StatementLine[];
    paymentRequests: {
        id: number;
        uuid: string;
        description: string;
        amount: string;
        status: string;
        url: string;
        createdAt: string;
    }[];
    issues: {
        id: number;
        reference: string;
        title: string;
        statusLabel: string;
        open: boolean;
        url: string;
    }[];
    documents: { id: number; title: string; url: string }[];
    options: {
        paymentMethods: Option[];
        chargeKinds: Option[];
        depositSchemes: Option[];
    };
    stripe: boolean;
}>();

const can = useCan();
const canManageMoney = computed(() => can('manage money'));
const live = computed(() => props.tenancy.status !== 'ended');

/* Each checklist line, and the date field it sets when ticked off. */
const checklistField: Record<string, string> = {
    info_sheet: 'info_sheet_served_on',
    prescribed: 'prescribed_info_served_on',
    gas: 'gas_cert_served_on',
    eicr: 'eicr_served_on',
    epc: 'epc_served_on',
};
const outstanding = computed(
    () => props.checklist.filter((item) => !item.done).length,
);

function tickOff(key: string): void {
    router.put(
        update.url(props.tenancy.id),
        { [checklistField[key]]: today() },
        { preserveScroll: true },
    );
}

const dueDay = computed(() => {
    const n = props.tenancy.rent_due_day;

    if (props.tenancy.rent_frequency === 'weekly') {
        return `every ${['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'][n - 1]}`;
    }

    const suffix =
        n % 10 === 1 && n !== 11
            ? 'st'
            : n % 10 === 2 && n !== 12
              ? 'nd'
              : n % 10 === 3 && n !== 13
                ? 'rd'
                : 'th';

    return `on the ${n}${suffix} of each month`;
});

const scheme = computed(
    () =>
        props.options.depositSchemes.find(
            (s) => s.value === props.tenancy.deposit_scheme,
        )?.label ?? null,
);

/* Add a charge: rent that isn't added on its own, a bill, damage. */
const chargeOpen = ref(false);
const chargeForm = useForm({
    tenancy_id: props.tenancy.id,
    kind: 'utilities',
    description: '',
    due_on: today(),
    amount: '',
});

function saveCharge(): void {
    chargeForm.post(storeCharge.url(), {
        preserveScroll: true,
        onSuccess: () => {
            chargeOpen.value = false;
            chargeForm.reset();
        },
    });
}

/* A card payment link (Stripe). */
const linkOpen = ref(false);
const linkForm = useForm({
    tenancy_id: props.tenancy.id,
    description: `Rent for ${props.tenancy.place}`,
    amount:
        props.money.balance > 0
            ? poundsInput(props.money.balance)
            : props.tenancy.rent_amount,
    payer_name: props.tenant.name,
    payer_email: props.tenant.email ?? '',
});

function saveLink(): void {
    linkForm
        .transform((data) => ({
            ...data,
            payer_email: data.payer_email || null,
        }))
        .post(storeRequest.url(), {
            preserveScroll: true,
            onSuccess: () => (linkOpen.value = false),
        });
}

const requestState: Record<string, string> = {
    open: 'Waiting',
    paid: 'Paid',
    cancelled: 'Cancelled',
    expired: 'Expired',
};
</script>

<template>
    <PageHeader
        :title="tenant.name"
        :description="tenancy.place"
        :back="{ href: tenant.url, label: tenant.name }"
        head-title="Tenancy"
    >
        <template #meta>
            <StatusBadge
                :label="tenancy.statusLabel"
                :tone="toneFor(tenancy.status)"
            />
            <StatusBadge
                v-if="tenancy.isSample"
                label="Made-up sample"
                tone="neutral"
            />
        </template>
        <template #actions>
            <RecordPaymentDialog
                v-if="canManageMoney && live"
                :tenancy-id="tenancy.id"
                :amount="
                    money.balance > 0
                        ? poundsInput(money.balance)
                        : tenancy.rent_amount
                "
                :methods="options.paymentMethods"
            />
            <Button as-child variant="outline" class="min-h-10">
                <Link :href="edit.url(tenancy.id)"
                    ><Pencil /> Change tenancy</Link
                >
            </Button>
        </template>
    </PageHeader>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <div
                v-if="tenancy.depositLate"
                class="flex gap-3 rounded-xl border border-bad/30 bg-bad-soft px-5 py-4 text-bad"
                role="alert"
            >
                <AlertTriangle
                    class="mt-0.5 size-5 shrink-0"
                    aria-hidden="true"
                />
                <p>
                    <strong
                        >The deposit should have been protected by
                        {{ date(tenancy.depositDeadline, 'long') }}.</strong
                    >
                    Protect it in a scheme today and give
                    {{ tenant.firstName }} the scheme's information. A court can
                    order you to pay up to three times the deposit for late
                    protection.
                </p>
            </div>
            <div
                v-if="tenancy.notice_received_on && live"
                class="flex gap-3 rounded-xl border border-warn/30 bg-warn-soft px-5 py-4 text-warn"
                role="note"
            >
                <AlertTriangle
                    class="mt-0.5 size-5 shrink-0"
                    aria-hidden="true"
                />
                <p>
                    {{ tenant.firstName }} gave notice on
                    {{ date(tenancy.notice_received_on, 'long') }}.
                    <template v-if="tenancy.ends_on"
                        >They're moving out on
                        {{ date(tenancy.ends_on, 'long') }}.</template
                    >
                    <template v-else-if="tenancy.earliestEnd"
                        >The earliest the tenancy can end is
                        {{ date(tenancy.earliestEnd, 'long') }}.</template
                    >
                </p>
            </div>

            <Panel
                title="Move-in checklist"
                :description="
                    outstanding
                        ? `${plural(outstanding, 'thing')} still to do. The law expects all of these.`
                        : 'All done.'
                "
            >
                <ul class="divide-y divide-border">
                    <li
                        v-for="item in checklist"
                        :key="item.key"
                        class="flex flex-wrap items-center justify-between gap-3 py-3"
                    >
                        <span class="flex min-w-0 items-start gap-3">
                            <CircleCheck
                                v-if="item.done"
                                class="mt-0.5 size-5 shrink-0 text-good"
                                aria-hidden="true"
                            />
                            <Circle
                                v-else
                                class="mt-0.5 size-5 shrink-0 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <span>
                                <span class="block">{{ item.label }}</span>
                                <span
                                    v-if="item.done"
                                    class="block text-sm text-muted-foreground"
                                >
                                    <span class="sr-only">Done</span
                                    ><template v-if="item.date">
                                        {{ date(item.date, 'long') }}</template
                                    >
                                </span>
                                <span
                                    v-else-if="item.due"
                                    class="block text-sm font-medium"
                                    :class="
                                        item.due < today()
                                            ? 'text-bad'
                                            : 'text-warn'
                                    "
                                >
                                    {{
                                        item.due < today()
                                            ? 'Was due by'
                                            : 'Due by'
                                    }}
                                    {{ date(item.due, 'long') }}
                                </span>
                                <span
                                    v-else
                                    class="block text-sm text-muted-foreground"
                                    >Not done yet</span
                                >
                            </span>
                        </span>
                        <template v-if="!item.done && live">
                            <Button
                                v-if="checklistField[item.key]"
                                variant="outline"
                                size="sm"
                                class="min-h-10"
                                @click="tickOff(item.key)"
                            >
                                Done today
                            </Button>
                            <Button
                                v-else-if="item.key === 'right_to_rent'"
                                as-child
                                variant="outline"
                                size="sm"
                                class="min-h-10"
                            >
                                <Link :href="editTenant.url(tenant.id)"
                                    >Add the check</Link
                                >
                            </Button>
                            <Button
                                v-else
                                as-child
                                variant="outline"
                                size="sm"
                                class="min-h-10"
                            >
                                <Link :href="edit.url(tenancy.id)"
                                    >Add the details</Link
                                >
                            </Button>
                        </template>
                    </li>
                </ul>
                <template #footer>
                    <p class="text-sm text-muted-foreground">
                        "Done today" records today's date. For another date, use
                        <Link
                            :href="edit.url(tenancy.id)"
                            class="font-medium text-primary underline underline-offset-4"
                            >Change tenancy</Link
                        >.
                    </p>
                </template>
            </Panel>

            <Panel
                title="Rent statement"
                description="Newest first. Rent is added on its due date."
            >
                <template #actions>
                    <Dialog
                        v-if="canManageMoney && live"
                        v-model:open="chargeOpen"
                    >
                        <DialogTrigger as-child>
                            <Button variant="ghost" size="sm" class="min-h-9"
                                ><Plus /> Add a charge</Button
                            >
                        </DialogTrigger>
                        <DialogContent class="sm:max-w-lg">
                            <DialogHeader>
                                <DialogTitle class="text-xl"
                                    >Add a charge</DialogTitle
                                >
                                <DialogDescription class="text-base"
                                    >Something {{ tenant.firstName }} owes on
                                    top of the rent, like a
                                    bill.</DialogDescription
                                >
                            </DialogHeader>
                            <form
                                id="charge-form"
                                class="space-y-4"
                                @submit.prevent="saveCharge"
                            >
                                <FormSelect
                                    v-model="chargeForm.kind"
                                    label="What kind?"
                                    :options="options.chargeKinds"
                                    :error="chargeForm.errors.kind"
                                />
                                <FormText
                                    v-model="chargeForm.description"
                                    label="Description"
                                    :maxlength="160"
                                    :error="chargeForm.errors.description"
                                />
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <FormMoney
                                        v-model="chargeForm.amount"
                                        label="Amount"
                                        :error="chargeForm.errors.amount"
                                    />
                                    <FormText
                                        v-model="chargeForm.due_on"
                                        label="Due on"
                                        type="date"
                                        :error="chargeForm.errors.due_on"
                                    />
                                </div>
                            </form>
                            <DialogFooter class="gap-2">
                                <DialogClose as-child>
                                    <Button variant="outline" class="min-h-11"
                                        >Cancel</Button
                                    >
                                </DialogClose>
                                <Button
                                    type="submit"
                                    form="charge-form"
                                    class="min-h-11"
                                    :disabled="chargeForm.processing"
                                    >Save charge</Button
                                >
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                    <Button as-child variant="ghost" size="sm" class="min-h-9">
                        <a :href="statementCsv.url(tenancy.id)"
                            ><Download /> Download</a
                        >
                    </Button>
                </template>

                <div
                    v-if="statement.length"
                    class="-mx-5 overflow-x-auto sm:mx-0"
                >
                    <table class="tabular w-full min-w-[34rem]">
                        <thead>
                            <tr
                                class="border-b border-border text-left text-sm text-muted-foreground"
                            >
                                <th
                                    scope="col"
                                    class="px-5 py-2 font-medium sm:pl-0"
                                >
                                    Date
                                </th>
                                <th scope="col" class="px-3 py-2 font-medium">
                                    What
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-right font-medium"
                                >
                                    Due
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-right font-medium"
                                >
                                    Paid
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-right font-medium"
                                >
                                    Owed after
                                </th>
                                <th
                                    v-if="canManageMoney"
                                    scope="col"
                                    class="py-2 pr-5 sm:pr-0"
                                >
                                    <span class="sr-only">Remove</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="line in statement"
                                :key="`${line.type}-${line.id}`"
                                class="border-b border-border/60 last:border-0"
                                :class="
                                    line.future ? 'text-muted-foreground' : ''
                                "
                            >
                                <td
                                    class="px-5 py-2.5 whitespace-nowrap sm:pl-0"
                                >
                                    {{ date(line.date, 'short') }}
                                </td>
                                <td class="px-3 py-2.5">
                                    {{ line.description
                                    }}<span v-if="line.future" class="text-sm">
                                        (coming up)</span
                                    >
                                </td>
                                <td class="px-3 py-2.5 text-right">
                                    {{ line.chargeLabel }}
                                </td>
                                <td
                                    class="px-3 py-2.5 text-right font-medium"
                                    :class="line.future ? '' : 'text-good'"
                                >
                                    {{ line.paymentLabel }}
                                </td>
                                <td
                                    class="px-3 py-2.5 text-right"
                                    :class="
                                        !line.future && line.balance > 0
                                            ? 'font-semibold text-bad'
                                            : ''
                                    "
                                >
                                    {{
                                        line.balance < 0
                                            ? `${formatMoney(-line.balance)} credit`
                                            : line.balanceLabel
                                    }}
                                </td>
                                <td
                                    v-if="canManageMoney"
                                    class="py-1 pr-5 text-right sm:pr-0"
                                >
                                    <ConfirmButton
                                        :href="
                                            line.type === 'payment'
                                                ? destroyPayment.url(line.id)
                                                : destroyCharge.url(line.id)
                                        "
                                        method="delete"
                                        :title="
                                            line.type === 'payment'
                                                ? 'Remove this payment?'
                                                : 'Remove this charge?'
                                        "
                                        :description="`${line.description}, ${date(line.date, 'long')}. Only remove it if it was added by mistake.`"
                                        confirm-label="Remove"
                                        variant="ghost"
                                        size="sm"
                                        danger
                                        label="Remove"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-else class="text-muted-foreground">
                    Nothing yet. Rent appears here from its first due date.
                </p>
            </Panel>

            <Panel
                v-if="stripe && canManageMoney"
                title="Card payment links"
                description="Send a link and they pay by card. It's marked as paid here when the money arrives."
            >
                <template #actions>
                    <Dialog v-model:open="linkOpen">
                        <DialogTrigger as-child>
                            <Button variant="ghost" size="sm" class="min-h-9"
                                ><Link2 /> Make a link</Button
                            >
                        </DialogTrigger>
                        <DialogContent class="sm:max-w-lg">
                            <DialogHeader>
                                <DialogTitle class="text-xl"
                                    >Make a payment link</DialogTitle
                                >
                                <DialogDescription class="text-base"
                                    >You'll get a link to send by text, WhatsApp
                                    or email.</DialogDescription
                                >
                            </DialogHeader>
                            <form
                                id="link-form"
                                class="space-y-4"
                                @submit.prevent="saveLink"
                            >
                                <FormText
                                    v-model="linkForm.description"
                                    label="What it's for"
                                    hint="They'll see this when they pay."
                                    :maxlength="200"
                                    :error="linkForm.errors.description"
                                />
                                <FormMoney
                                    v-model="linkForm.amount"
                                    label="Amount"
                                    hint="Between £1 and £25,000."
                                    :error="linkForm.errors.amount"
                                />
                                <FormText
                                    v-model="linkForm.payer_name"
                                    label="Their name"
                                    :maxlength="120"
                                    :error="linkForm.errors.payer_name"
                                />
                                <FormText
                                    v-model="linkForm.payer_email"
                                    label="Their email"
                                    type="email"
                                    optional
                                    hint="For their receipt."
                                    :error="linkForm.errors.payer_email"
                                />
                            </form>
                            <DialogFooter class="gap-2">
                                <DialogClose as-child>
                                    <Button variant="outline" class="min-h-11"
                                        >Cancel</Button
                                    >
                                </DialogClose>
                                <Button
                                    type="submit"
                                    form="link-form"
                                    class="min-h-11"
                                    :disabled="linkForm.processing"
                                    >Make the link</Button
                                >
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                </template>
                <ul
                    v-if="paymentRequests.length"
                    class="divide-y divide-border"
                >
                    <li
                        v-for="request in paymentRequests"
                        :key="request.id"
                        class="flex flex-wrap items-center justify-between gap-3 py-3"
                    >
                        <span class="min-w-0">
                            <span class="block font-medium"
                                >{{ request.description }},
                                {{ request.amount }}</span
                            >
                            <span
                                class="mt-1 flex items-center gap-2 text-sm text-muted-foreground"
                            >
                                <StatusBadge
                                    :label="
                                        requestState[request.status] ??
                                        request.status
                                    "
                                    :tone="
                                        request.status === 'open'
                                            ? 'warn'
                                            : toneFor(request.status)
                                    "
                                />
                                Made {{ relative(request.createdAt) }}
                            </span>
                        </span>
                        <span
                            v-if="request.status === 'open'"
                            class="flex gap-1"
                        >
                            <Button
                                variant="outline"
                                size="sm"
                                class="min-h-9"
                                @click="
                                    copyText(
                                        request.url,
                                        'Link copied. Paste it into a text or email.',
                                    )
                                "
                            >
                                <Copy /> Copy link
                            </Button>
                            <ConfirmButton
                                :href="destroyRequest.url(request.uuid)"
                                method="delete"
                                title="Cancel this link?"
                                description="The link stops working straight away."
                                confirm-label="Cancel the link"
                                cancel-label="Keep it"
                                variant="ghost"
                                size="sm"
                                danger
                                label="Cancel"
                            />
                        </span>
                    </li>
                </ul>
                <p v-else class="text-muted-foreground">No links made yet.</p>
            </Panel>

            <Panel title="Repairs and complaints">
                <ul v-if="issues.length" class="divide-y divide-border">
                    <li v-for="issue in issues" :key="issue.id">
                        <Link
                            :href="issue.url"
                            class="flex flex-wrap items-center justify-between gap-3 py-3 hover:text-primary"
                        >
                            <span
                                ><span class="text-muted-foreground">{{
                                    issue.reference
                                }}</span>
                                {{ issue.title }}</span
                            >
                            <StatusBadge
                                :label="issue.statusLabel"
                                :tone="issue.open ? 'warn' : 'good'"
                            />
                        </Link>
                    </li>
                </ul>
                <p v-else class="text-muted-foreground">
                    Nothing reported for this tenancy.
                </p>
            </Panel>
        </div>

        <div class="space-y-6">
            <Panel title="Rent">
                <p
                    class="text-2xl font-semibold"
                    :class="money.balance > 0 ? 'text-bad' : 'text-good'"
                >
                    {{ money.balanceLabel }}
                </p>
                <p
                    v-if="money.balance > 0 && money.daysOverdue"
                    class="mt-1 text-muted-foreground"
                >
                    {{ plural(money.daysOverdue, 'day') }} late<template
                        v-if="money.monthsBehind >= 1"
                        >, about
                        {{ plural(money.monthsBehind, 'month') }}
                        behind</template
                    >.
                </p>
                <dl class="mt-4 space-y-3">
                    <div v-if="money.nextDue">
                        <dt class="text-sm text-muted-foreground">Next due</dt>
                        <dd class="font-medium">
                            {{ money.nextDue.amount }} on
                            {{ date(money.nextDue.date, 'weekday') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Rent</dt>
                        <dd class="font-medium">
                            {{ tenancy.rentLabel }}, due {{ dueDay }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Bills</dt>
                        <dd class="font-medium">
                            {{
                                tenancy.bills_included
                                    ? 'Included in the rent'
                                    : 'Paid by the tenant'
                            }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">
                            Paid in total
                        </dt>
                        <dd class="font-medium">{{ money.paid }}</dd>
                    </div>
                    <div v-if="live">
                        <dt class="text-sm text-muted-foreground">
                            Rent can next go up from
                        </dt>
                        <dd class="font-medium">
                            {{ date(tenancy.earliestRentIncrease, 'long') }}
                        </dd>
                        <dd class="text-sm text-muted-foreground">
                            Once a year, with two months' notice on the
                            government form.
                        </dd>
                    </div>
                </dl>
            </Panel>

            <Panel title="Tenant">
                <Link
                    :href="tenant.url"
                    class="text-lg font-semibold text-primary underline underline-offset-4"
                    >{{ tenant.name }}</Link
                >
                <p
                    v-if="tenancy.other_tenants"
                    class="mt-1 text-muted-foreground"
                >
                    With {{ tenancy.other_tenants }}
                </p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <Button
                        v-if="telUrl(tenant.phone)"
                        as-child
                        variant="outline"
                        size="sm"
                        class="min-h-10"
                    >
                        <a :href="telUrl(tenant.phone) ?? undefined"
                            ><Phone /> Call</a
                        >
                    </Button>
                    <Button
                        v-if="smsUrl(tenant.phone)"
                        as-child
                        variant="outline"
                        size="sm"
                        class="min-h-10"
                    >
                        <a :href="smsUrl(tenant.phone) ?? undefined"
                            ><MessageSquareText /> Text</a
                        >
                    </Button>
                    <Button
                        v-if="mailUrl(tenant.email)"
                        as-child
                        variant="outline"
                        size="sm"
                        class="min-h-10"
                    >
                        <a :href="mailUrl(tenant.email) ?? undefined"
                            ><Mail /> Email</a
                        >
                    </Button>
                </div>
            </Panel>

            <Panel title="Dates and deposit">
                <dl class="space-y-3">
                    <div>
                        <dt class="text-sm text-muted-foreground">Moved in</dt>
                        <dd class="font-medium">
                            {{ date(tenancy.starts_on, 'long') }}
                        </dd>
                    </div>
                    <div v-if="tenancy.ends_on">
                        <dt class="text-sm text-muted-foreground">
                            {{
                                tenancy.status === 'ended'
                                    ? 'Moved out'
                                    : 'Moving out'
                            }}
                        </dt>
                        <dd class="font-medium">
                            {{ date(tenancy.ends_on, 'long') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Deposit</dt>
                        <dd class="font-medium">
                            {{ tenancy.depositLabel ?? 'None taken' }}
                        </dd>
                        <dd
                            v-if="tenancy.depositLabel"
                            class="text-sm text-muted-foreground"
                        >
                            {{
                                scheme
                                    ? `${scheme}${tenancy.deposit_reference ? `, reference ${tenancy.deposit_reference}` : ''}`
                                    : 'Not protected yet'
                            }}
                        </dd>
                    </div>
                </dl>
                <Link
                    :href="tenancy.homeUrl"
                    class="mt-4 inline-block text-sm font-medium text-primary underline underline-offset-4"
                    >About the home</Link
                >
            </Panel>

            <Panel
                v-if="tenancy.portalUrl && live"
                title="Their private link"
                :description="`${tenant.firstName} can report repairs, send messages and see their rent here, without a password.`"
            >
                <div class="flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        class="min-h-10"
                        @click="
                            copyText(
                                tenancy.portalUrl,
                                'Link copied. Send it only to the tenant.',
                            )
                        "
                    >
                        <Copy /> Copy link
                    </Button>
                    <Button
                        as-child
                        variant="outline"
                        size="sm"
                        class="min-h-10"
                    >
                        <a
                            :href="tenancy.portalUrl"
                            target="_blank"
                            rel="noopener"
                            ><ExternalLink /> Open it</a
                        >
                    </Button>
                </div>
                <template #footer>
                    <ConfirmButton
                        :href="portalLink.url(tenancy.id)"
                        method="post"
                        title="Make a new link?"
                        description="The old link stops working. Do this if the link has been shared with someone else."
                        confirm-label="Make a new link"
                        variant="ghost"
                        size="sm"
                    >
                        <RefreshCw /> Make a new link
                    </ConfirmButton>
                </template>
            </Panel>

            <Panel title="Documents">
                <ul v-if="documents.length" class="space-y-2">
                    <li v-for="doc in documents" :key="doc.id">
                        <a
                            :href="doc.url"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-start gap-2 text-primary underline underline-offset-4"
                        >
                            <FileText
                                class="mt-0.5 size-4 shrink-0"
                                aria-hidden="true"
                            />
                            {{ doc.title }}
                        </a>
                    </li>
                </ul>
                <p v-else class="text-muted-foreground">
                    No documents yet. Keep the agreement and certificates here.
                </p>
            </Panel>

            <ConfirmButton
                :href="destroy.url(tenancy.id)"
                method="delete"
                title="Delete this tenancy?"
                description="Only for a tenancy added by mistake. If they've moved out, change the tenancy and mark it as moved out instead."
                confirm-label="Delete"
                variant="ghost"
                danger
                label="Delete this tenancy"
            />
        </div>
    </div>
</template>
