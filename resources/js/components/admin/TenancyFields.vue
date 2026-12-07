<script setup lang="ts">
/*
 * The tenancy part of a form: home, dates, rent and deposit. "short" is for
 * adding someone new (the rest is ticked off on the tenancy page later);
 * "full" shows every date for the legal checklist.
 */
import { computed, watch } from 'vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormMoney from '@/components/admin/form/FormMoney.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import { money } from '@/lib/format';
import type { HomeOption, Option } from '@/types';

export type TenancyData = {
    property_id: number | null;
    room_id: number | null;
    other_tenants: string;
    starts_on: string;
    ends_on: string;
    status?: string;
    rent_amount: string;
    rent_frequency: 'monthly' | 'weekly';
    rent_due_day: number;
    bills_included: boolean;
    deposit_amount: string;
    deposit_received_on?: string;
    deposit_scheme?: string | null;
    deposit_reference?: string;
    deposit_protected_on?: string;
    prescribed_info_served_on?: string;
    info_sheet_served_on?: string;
    gas_cert_served_on?: string;
    epc_served_on?: string;
    eicr_served_on?: string;
    last_rent_increase_on?: string;
    notice_received_on?: string;
    notes?: string;
};

const props = withDefaults(
    defineProps<{
        /** A useForm() object with these fields (it may have others too). */
        form: TenancyData & { errors: Partial<Record<string, string>> };
        homes: HomeOption[];
        options: { depositSchemes: Option[]; tenancyStatuses: Option[] };
        mode?: 'short' | 'full';
    }>(),
    { mode: 'short' },
);

const home = computed(
    () => props.homes.find((h) => h.id === props.form.property_id) ?? null,
);
const byRoom = computed(
    () => home.value?.letType === 'rooms' && home.value.rooms.length > 0,
);

// A new home clears a room from a different home.
watch(
    () => props.form.property_id,
    () => {
        if (!home.value?.rooms.some((r) => r.id === props.form.room_id)) {
            props.form.room_id = null;
        }
    },
);

/* The legal limit: five weeks' rent, or six if the rent is £50,000 a year or more. */
const depositCap = computed(() => {
    const rent = Math.round(
        Number(String(props.form.rent_amount).replace(/[£,\s]/g, '')) * 100,
    );

    if (!rent) {
        return null;
    }

    const yearly =
        props.form.rent_frequency === 'weekly' ? rent * 52 : rent * 12;
    const weeks = yearly >= 5_000_000 ? 6 : 5;

    return { weeks, pence: Math.floor((yearly / 52) * weeks) };
});

const dueDays = computed(() =>
    props.form.rent_frequency === 'weekly'
        ? [
              'Monday',
              'Tuesday',
              'Wednesday',
              'Thursday',
              'Friday',
              'Saturday',
              'Sunday',
          ].map((day, i) => ({ value: i + 1, label: day }))
        : Array.from({ length: 28 }, (_, i) => ({
              value: i + 1,
              label: ordinal(i + 1),
          })),
);

function ordinal(n: number): string {
    const suffix =
        n % 10 === 1 && n !== 11
            ? 'st'
            : n % 10 === 2 && n !== 12
              ? 'nd'
              : n % 10 === 3 && n !== 13
                ? 'rd'
                : 'th';

    return `The ${n}${suffix}`;
}
</script>

<template>
    <div class="space-y-6">
        <fieldset class="space-y-5">
            <legend class="mb-1 text-lg font-semibold">Where they live</legend>
            <FormSelect
                v-model="form.property_id"
                label="Home"
                :options="homes.map((h) => ({ value: h.id, label: h.name }))"
                placeholder="Choose a home"
                :error="form.errors.property_id"
            />
            <FormSelect
                v-if="byRoom"
                v-model="form.room_id"
                label="Room"
                :options="
                    home?.rooms.map((r) => ({ value: r.id, label: r.name })) ??
                    []
                "
                placeholder="Choose a room"
                :error="form.errors.room_id"
            />
            <FormText
                v-else-if="home"
                v-model="form.other_tenants"
                label="Anyone else on the agreement?"
                hint="Names of joint tenants, if any."
                optional
                :maxlength="255"
                :error="form.errors.other_tenants"
            />
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="mb-1 text-lg font-semibold">Dates</legend>
            <div class="grid gap-5 sm:grid-cols-2">
                <FormText
                    v-model="form.starts_on"
                    label="Moving in"
                    type="date"
                    :error="form.errors.starts_on"
                />
                <FormText
                    v-model="form.ends_on"
                    label="Moving out"
                    type="date"
                    optional
                    hint="Leave empty unless notice has been given. Tenancies no longer have fixed end dates."
                    :error="form.errors.ends_on"
                />
            </div>
            <FormSelect
                v-if="mode === 'full' && form.status !== undefined"
                v-model="form.status"
                label="Where things stand"
                :options="options.tenancyStatuses"
                :error="form.errors.status"
            />
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="mb-1 text-lg font-semibold">Rent</legend>
            <div class="grid gap-5 sm:grid-cols-2">
                <FormMoney
                    v-model="form.rent_amount"
                    label="Rent"
                    :error="form.errors.rent_amount"
                />
                <ChoiceGroup
                    v-model="form.rent_frequency"
                    legend="How often?"
                    :options="[
                        { value: 'monthly', label: 'Monthly' },
                        { value: 'weekly', label: 'Weekly' },
                    ]"
                />
            </div>
            <FormSelect
                v-model="form.rent_due_day"
                :label="
                    form.rent_frequency === 'weekly' ? 'Due every' : 'Due on'
                "
                :options="dueDays"
                :error="form.errors.rent_due_day"
            />
            <FormCheck
                v-model="form.bills_included"
                label="Bills are included in the rent"
            />
        </fieldset>

        <fieldset class="space-y-5">
            <legend class="mb-1 text-lg font-semibold">Deposit</legend>
            <FormMoney
                v-model="form.deposit_amount"
                label="Deposit"
                optional
                :hint="
                    depositCap
                        ? `The most you can take is ${depositCap.weeks} weeks' rent: ${money(depositCap.pence)}.`
                        : 'No more than five weeks’ rent.'
                "
                :error="form.errors.deposit_amount"
            />
            <template v-if="mode === 'full'">
                <div class="grid gap-5 sm:grid-cols-2">
                    <FormText
                        v-model="form.deposit_received_on"
                        label="Deposit received"
                        type="date"
                        optional
                        :error="form.errors.deposit_received_on"
                    />
                    <FormText
                        v-model="form.deposit_protected_on"
                        label="Protected in a scheme on"
                        type="date"
                        optional
                        hint="Within 30 days of receiving it."
                        :error="form.errors.deposit_protected_on"
                    />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <FormSelect
                        v-model="form.deposit_scheme"
                        label="Scheme"
                        :options="options.depositSchemes"
                        placeholder="Not protected yet"
                        :error="form.errors.deposit_scheme"
                    />
                    <FormText
                        v-model="form.deposit_reference"
                        label="Scheme reference"
                        optional
                        :maxlength="80"
                        :error="form.errors.deposit_reference"
                    />
                </div>
                <FormText
                    v-model="form.prescribed_info_served_on"
                    label="Deposit information given to the tenant on"
                    type="date"
                    optional
                    hint="The scheme's 'prescribed information', also within 30 days."
                    :error="form.errors.prescribed_info_served_on"
                />
            </template>
        </fieldset>

        <fieldset v-if="mode === 'full'" class="space-y-5">
            <legend class="mb-1 text-lg font-semibold">
                Papers given to the tenant
            </legend>
            <div class="grid gap-5 sm:grid-cols-2">
                <FormText
                    v-model="form.info_sheet_served_on"
                    label="Renters' Rights Act information sheet"
                    type="date"
                    optional
                    :error="form.errors.info_sheet_served_on"
                />
                <FormText
                    v-model="form.gas_cert_served_on"
                    label="Gas safety certificate"
                    type="date"
                    optional
                    :error="form.errors.gas_cert_served_on"
                />
                <FormText
                    v-model="form.epc_served_on"
                    label="Energy certificate (EPC)"
                    type="date"
                    optional
                    :error="form.errors.epc_served_on"
                />
                <FormText
                    v-model="form.eicr_served_on"
                    label="Electrical safety report (EICR)"
                    type="date"
                    optional
                    :error="form.errors.eicr_served_on"
                />
            </div>
        </fieldset>

        <fieldset v-if="mode === 'full'" class="space-y-5">
            <legend class="mb-1 text-lg font-semibold">Other dates</legend>
            <div class="grid gap-5 sm:grid-cols-2">
                <FormText
                    v-model="form.last_rent_increase_on"
                    label="Last rent rise"
                    type="date"
                    optional
                    hint="Rent can go up once a year, with two months' notice."
                    :error="form.errors.last_rent_increase_on"
                />
                <FormText
                    v-model="form.notice_received_on"
                    label="Tenant gave notice on"
                    type="date"
                    optional
                    :error="form.errors.notice_received_on"
                />
            </div>
            <FormTextarea
                v-model="form.notes"
                label="Notes"
                optional
                :rows="4"
                :maxlength="10000"
                :error="form.errors.notes"
            />
        </fieldset>
    </div>
</template>
