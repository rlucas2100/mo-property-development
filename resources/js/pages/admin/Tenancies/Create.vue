<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import TenancyFields from '@/components/admin/TenancyFields.vue';
import { Button } from '@/components/ui/button';
import { today } from '@/lib/format';
import { store } from '@/routes/admin/tenancies';
import {
    create as createTenant,
    index as tenantsIndex,
} from '@/routes/admin/tenants';
import type { HomeOption, Option } from '@/types';

const props = defineProps<{
    tenants: { id: number; name: string }[];
    homes: HomeOption[];
    options: { depositSchemes: Option[]; tenancyStatuses: Option[] };
    initial: {
        tenant_id: number | null;
        property_id: number | null;
        room_id: number | null;
    };
}>();

const startHome = props.homes.find((h) => h.id === props.initial.property_id);

const form = useForm({
    tenant_id: props.initial.tenant_id,
    property_id: props.initial.property_id,
    room_id: props.initial.room_id,
    other_tenants: '',
    starts_on: today(),
    ends_on: '',
    rent_amount: '',
    rent_frequency: 'monthly' as 'monthly' | 'weekly',
    rent_due_day: 1,
    bills_included: startHome?.letType === 'rooms',
    deposit_amount: '',
});

function submit(): void {
    form.transform((data) => ({
        ...data,
        other_tenants: data.other_tenants.trim() || null,
        ends_on: data.ends_on || null,
        deposit_amount: data.deposit_amount || null,
    })).post(store.url());
}
</script>

<template>
    <PageHeader
        title="Add a tenancy"
        description="For someone already saved as a tenant, moving into one of your homes."
        :back="{ href: tenantsIndex.url(), label: 'Tenants' }"
    />

    <form class="max-w-3xl space-y-6" @submit.prevent="submit">
        <Panel title="Who">
            <FormSelect
                v-model="form.tenant_id"
                label="Tenant"
                :options="tenants.map((t) => ({ value: t.id, label: t.name }))"
                placeholder="Choose a tenant"
                :error="form.errors.tenant_id"
            />
            <p class="mt-3 text-sm text-muted-foreground">
                Someone new?
                <Link
                    :href="createTenant.url()"
                    class="font-medium text-primary underline underline-offset-4"
                    >Add them as a tenant</Link
                >
                and their tenancy at the same time.
            </p>
        </Panel>

        <Panel>
            <TenancyFields
                :form="form"
                :homes="homes"
                :options="options"
                mode="short"
            />
        </Panel>

        <Button
            type="submit"
            class="min-h-12 px-8 text-base"
            :disabled="form.processing"
            >Save and open the move-in checklist</Button
        >
    </form>
</template>
