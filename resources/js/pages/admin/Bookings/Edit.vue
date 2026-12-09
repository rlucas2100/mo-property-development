<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Inbox, Info } from '@lucide/vue';
import { computed } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormMoney from '@/components/admin/form/FormMoney.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import RecordPaymentDialog from '@/components/admin/RecordPaymentDialog.vue';
import ShortLetMeter from '@/components/admin/ShortLetMeter.vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import { Button } from '@/components/ui/button';
import { useCan } from '@/composables/useCan';
import { date, plural } from '@/lib/format';
import { clean } from '@/lib/forms';
import { destroy, index, store, update } from '@/routes/admin/bookings';
import type { Option } from '@/types';

type Limit = {
    applies: boolean;
    nights: number;
    limit: number;
    left: number;
    level: 'none' | 'fine' | 'close' | 'over';
};

const props = defineProps<{
    booking: {
        id: number;
        property_id: number;
        property: string | null;
        platform: string;
        status: string;
        guest_name: string | null;
        guest_email: string | null;
        guest_phone: string | null;
        guests: number | null;
        check_in: string;
        check_out: string;
        nights: number;
        total_amount: string | null;
        payout_amount: string | null;
        cleaning_fee: string | null;
        cleaned: boolean;
        notes: string | null;
        imported: boolean;
        payments: { id: number; amount: string; paidOn: string }[];
    } | null;
    homes: {
        id: number;
        name: string;
        shortStay: boolean;
        limit: Limit | null;
    }[];
    options: {
        platforms: Option[];
        statuses: Option[];
        paymentMethods: Option[];
    };
    initial: {
        property_id: number | null;
        check_in: string | null;
        check_out?: string | null;
        guest_name?: string | null;
        guest_email?: string | null;
        guest_phone?: string | null;
        guests?: number | null;
        platform?: string | null;
    } | null;
    fromEnquiry: { id: number; name: string; url: string } | null;
}>();

const can = useCan();
const b = props.booking;
const i = props.initial;

const form = useForm({
    property_id: b?.property_id ?? i?.property_id ?? null,
    platform: b?.platform ?? i?.platform ?? 'airbnb',
    status: b?.status ?? 'confirmed',
    guest_name: b?.guest_name ?? i?.guest_name ?? '',
    guest_email: b?.guest_email ?? i?.guest_email ?? '',
    guest_phone: b?.guest_phone ?? i?.guest_phone ?? '',
    guests: b?.guests ?? i?.guests ?? null,
    check_in: b?.check_in ?? i?.check_in ?? '',
    check_out: b?.check_out ?? i?.check_out ?? '',
    total_amount: b?.total_amount ?? '',
    payout_amount: b?.payout_amount ?? '',
    cleaning_fee: b?.cleaning_fee ?? '',
    cleaned: b?.cleaned ?? false,
    notes: b?.notes ?? '',
});

const blocked = computed(() => form.status === 'blocked');
const home = computed(
    () => props.homes.find((h) => h.id === form.property_id) ?? null,
);
const nights = computed(() => {
    if (!form.check_in || !form.check_out) {
        return null;
    }

    const n = Math.round(
        (Date.parse(form.check_out) - Date.parse(form.check_in)) / 86_400_000,
    );

    return n > 0 ? n : null;
});

function submit(): void {
    const send = form.transform((data) => ({
        ...clean(data),
        guests: data.guests ? Number(data.guests) : null,
        ...(data.status === 'blocked'
            ? {
                  guest_name: null,
                  guest_email: null,
                  guest_phone: null,
                  guests: null,
              }
            : {}),
    }));

    if (b) {
        send.put(update.url(b.id));
    } else {
        send.post(store.url());
    }
}
</script>

<template>
    <PageHeader
        :title="
            booking
                ? booking.status === 'blocked'
                    ? 'Blocked dates'
                    : (booking.guest_name ?? 'Booking')
                : 'Add a booking'
        "
        :description="
            booking
                ? `${booking.property}, ${date(booking.check_in, 'weekday')} to ${date(booking.check_out, 'weekday')}`
                : 'A stay, or dates to block off.'
        "
        :back="{ href: index.url(), label: 'Short stays' }"
    >
        <template
            v-if="
                booking && can('manage money') && booking.status === 'confirmed'
            "
            #actions
        >
            <RecordPaymentDialog
                :booking-id="booking.id"
                :amount="booking.payout_amount ?? ''"
                :methods="options.paymentMethods"
                label="Record money received"
                variant="outline"
            />
        </template>
    </PageHeader>

    <p
        v-if="fromEnquiry"
        class="mb-6 flex items-center gap-2 rounded-xl border border-border bg-card px-5 py-4"
    >
        <Inbox
            class="size-5 text-gold-700 dark:text-gold-400"
            aria-hidden="true"
        />
        Filled in from
        <Link
            :href="fromEnquiry.url"
            class="font-medium text-primary underline underline-offset-4"
            >{{ fromEnquiry.name }}'s enquiry</Link
        >.
    </p>

    <div class="grid gap-6 lg:grid-cols-3">
        <form class="space-y-6 lg:col-span-2" @submit.prevent="submit">
            <p
                v-if="booking?.imported"
                class="flex gap-3 rounded-xl border border-border bg-muted/40 px-5 py-4"
            >
                <Info
                    class="mt-0.5 size-5 shrink-0 text-gold-700 dark:text-gold-400"
                    aria-hidden="true"
                />
                <span
                    >This came in from the Airbnb calendar. The dates follow
                    Airbnb, so change them there. You can add the guest's
                    details and money here.</span
                >
            </p>

            <Panel title="The stay">
                <div class="space-y-5">
                    <ChoiceGroup
                        v-model="form.status"
                        legend="What is it?"
                        :options="[
                            { value: 'confirmed', label: 'A booking' },
                            { value: 'enquiry', label: 'Not confirmed yet' },
                            {
                                value: 'blocked',
                                label: 'Dates blocked off',
                                hint: 'For repairs, your own use or a break.',
                            },
                            ...(booking
                                ? [{ value: 'cancelled', label: 'Cancelled' }]
                                : []),
                        ]"
                        :columns="2"
                    />
                    <FormSelect
                        v-model="form.property_id"
                        label="Home"
                        :options="
                            homes.map((h) => ({ value: h.id, label: h.name }))
                        "
                        placeholder="Choose a home"
                        :error="form.errors.property_id"
                    />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormText
                            v-model="form.check_in"
                            label="Check-in"
                            type="date"
                            :disabled="booking?.imported"
                            :error="form.errors.check_in"
                        />
                        <FormText
                            v-model="form.check_out"
                            label="Check-out"
                            type="date"
                            :min="form.check_in || undefined"
                            :disabled="booking?.imported"
                            :error="form.errors.check_out"
                        />
                    </div>
                    <p v-if="nights" class="font-medium">
                        {{ plural(nights, 'night') }}
                    </p>
                    <FormSelect
                        v-if="!blocked"
                        v-model="form.platform"
                        label="Booked through"
                        :options="options.platforms"
                        :error="form.errors.platform"
                    />
                </div>
            </Panel>

            <Panel v-if="!blocked" title="The guest">
                <div class="space-y-5">
                    <div class="grid gap-5 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <FormText
                                v-model="form.guest_name"
                                label="Name"
                                optional
                                :maxlength="120"
                                autocomplete="off"
                                :error="form.errors.guest_name"
                            />
                        </div>
                        <FormSelect
                            v-model="form.guests"
                            label="Guests"
                            optional
                            placeholder="Not known"
                            :options="
                                Array.from({ length: 12 }, (_, n) => ({
                                    value: n + 1,
                                    label: String(n + 1),
                                }))
                            "
                            :error="form.errors.guests"
                        />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormText
                            v-model="form.guest_phone"
                            label="Phone"
                            type="tel"
                            inputmode="tel"
                            optional
                            autocomplete="off"
                            :error="form.errors.guest_phone"
                        />
                        <FormText
                            v-model="form.guest_email"
                            label="Email"
                            type="email"
                            inputmode="email"
                            optional
                            autocomplete="off"
                            :error="form.errors.guest_email"
                        />
                    </div>
                </div>
            </Panel>

            <Panel v-if="!blocked" title="Money">
                <div class="grid gap-5 sm:grid-cols-3">
                    <FormMoney
                        v-model="form.total_amount"
                        label="Guest paid"
                        optional
                        :error="form.errors.total_amount"
                    />
                    <FormMoney
                        v-model="form.payout_amount"
                        label="You receive"
                        optional
                        hint="After Airbnb's fees."
                        :error="form.errors.payout_amount"
                    />
                    <FormMoney
                        v-model="form.cleaning_fee"
                        label="Cleaning fee"
                        optional
                        :error="form.errors.cleaning_fee"
                    />
                </div>
                <ul
                    v-if="booking?.payments.length"
                    class="mt-5 space-y-1 border-t border-border pt-4"
                >
                    <li v-for="p in booking.payments" :key="p.id">
                        Received {{ p.amount }} on {{ date(p.paidOn, 'long') }}
                    </li>
                </ul>
            </Panel>

            <Panel title="Notes and cleaning">
                <div class="space-y-5">
                    <FormCheck
                        v-if="booking && !blocked"
                        v-model="form.cleaned"
                        label="Cleaned after the stay"
                    />
                    <FormText
                        v-model="form.notes"
                        label="Notes"
                        optional
                        :maxlength="500"
                        :error="form.errors.notes"
                    />
                </div>
            </Panel>

            <Button
                type="submit"
                class="min-h-12 px-8 text-base"
                :disabled="form.processing"
                >{{ booking ? 'Save changes' : 'Save booking' }}</Button
            >
        </form>

        <div class="space-y-6">
            <ShortLetMeter
                v-if="home?.limit"
                :name="home.name"
                :limit="home.limit"
            />
            <ConfirmButton
                v-if="booking"
                :href="destroy.url(booking.id)"
                method="delete"
                :title="
                    booking.imported
                        ? 'Cancel this booking?'
                        : 'Delete this booking?'
                "
                :description="
                    booking.imported
                        ? 'It came from Airbnb, so it is marked as cancelled. Cancel it on Airbnb too.'
                        : 'It is removed from the calendar.'
                "
                :confirm-label="
                    booking.imported ? 'Mark as cancelled' : 'Delete'
                "
                variant="ghost"
                danger
                :label="
                    booking.imported
                        ? 'Cancel this booking'
                        : 'Delete this booking'
                "
            />
        </div>
    </div>
</template>
