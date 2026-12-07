<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import TenancyFields from '@/components/admin/TenancyFields.vue';
import { Button } from '@/components/ui/button';
import { show, update } from '@/routes/admin/tenancies';
import type { HomeOption, Option } from '@/types';

type Tenancy = {
    id: number;
    tenant_id: number;
    place: string;
    tenantName: string;
    property_id: number;
    room_id: number | null;
    other_tenants: string | null;
    starts_on: string;
    ends_on: string | null;
    status: string;
    rent_amount: string;
    rent_frequency: 'monthly' | 'weekly';
    rent_due_day: number;
    bills_included: boolean;
    deposit_amount: string | null;
    deposit_received_on: string | null;
    deposit_scheme: string | null;
    deposit_reference: string | null;
    deposit_protected_on: string | null;
    prescribed_info_served_on: string | null;
    info_sheet_served_on: string | null;
    gas_cert_served_on: string | null;
    epc_served_on: string | null;
    eicr_served_on: string | null;
    last_rent_increase_on: string | null;
    notice_received_on: string | null;
    notes: string | null;
};

const props = defineProps<{
    tenancy: Tenancy;
    homes: HomeOption[];
    options: { depositSchemes: Option[]; tenancyStatuses: Option[] };
}>();

const t = props.tenancy;
const form = useForm({
    property_id: t.property_id as number | null,
    room_id: t.room_id,
    other_tenants: t.other_tenants ?? '',
    starts_on: t.starts_on,
    ends_on: t.ends_on ?? '',
    status: t.status,
    rent_amount: t.rent_amount,
    rent_frequency: t.rent_frequency,
    rent_due_day: t.rent_due_day,
    bills_included: t.bills_included,
    deposit_amount: t.deposit_amount ?? '',
    deposit_received_on: t.deposit_received_on ?? '',
    deposit_scheme: t.deposit_scheme,
    deposit_reference: t.deposit_reference ?? '',
    deposit_protected_on: t.deposit_protected_on ?? '',
    prescribed_info_served_on: t.prescribed_info_served_on ?? '',
    info_sheet_served_on: t.info_sheet_served_on ?? '',
    gas_cert_served_on: t.gas_cert_served_on ?? '',
    epc_served_on: t.epc_served_on ?? '',
    eicr_served_on: t.eicr_served_on ?? '',
    last_rent_increase_on: t.last_rent_increase_on ?? '',
    notice_received_on: t.notice_received_on ?? '',
    notes: t.notes ?? '',
});

function submit(): void {
    form.transform((data) =>
        Object.fromEntries(
            Object.entries(data).map(([key, value]) => [
                key,
                typeof value === 'string' && value.trim() === '' ? null : value,
            ]),
        ),
    ).put(update.url(t.id));
}
</script>

<template>
    <PageHeader
        title="Change tenancy"
        :description="`${tenancy.tenantName}, ${tenancy.place}`"
        :back="{ href: show.url(tenancy.id), label: 'Tenancy' }"
    />

    <form class="max-w-3xl space-y-6" @submit.prevent="submit">
        <Panel>
            <TenancyFields
                :form="form"
                :homes="homes"
                :options="options"
                mode="full"
            />
        </Panel>

        <p class="text-muted-foreground">
            Changing the moving-out date updates where things stand for you. If
            the rent goes up, the date of the rise is recorded.
        </p>

        <Button
            type="submit"
            class="min-h-12 px-8 text-base"
            :disabled="form.processing"
            >Save changes</Button
        >
    </form>
</template>
