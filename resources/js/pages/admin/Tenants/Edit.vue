<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import { Button } from '@/components/ui/button';
import { today } from '@/lib/format';
import { show, update } from '@/routes/admin/tenants';

const props = defineProps<{
    tenant: {
        id: number;
        name: string;
        first_name: string;
        last_name: string | null;
        email: string | null;
        phone: string | null;
        emergency_name: string | null;
        emergency_phone: string | null;
        right_to_rent_checked_on: string | null;
        right_to_rent_expires_on: string | null;
        notes: string | null;
    };
}>();

const form = useForm({
    first_name: props.tenant.first_name,
    last_name: props.tenant.last_name ?? '',
    email: props.tenant.email ?? '',
    phone: props.tenant.phone ?? '',
    emergency_name: props.tenant.emergency_name ?? '',
    emergency_phone: props.tenant.emergency_phone ?? '',
    right_to_rent_checked_on: props.tenant.right_to_rent_checked_on ?? '',
    right_to_rent_expires_on: props.tenant.right_to_rent_expires_on ?? '',
    notes: props.tenant.notes ?? '',
});

function submit(): void {
    form.transform((data) =>
        Object.fromEntries(
            Object.entries(data).map(([key, value]) => [
                key,
                typeof value === 'string' &&
                value.trim() === '' &&
                key !== 'first_name'
                    ? null
                    : value,
            ]),
        ),
    ).put(update.url(props.tenant.id));
}
</script>

<template>
    <PageHeader
        :title="`Change ${tenant.name}'s details`"
        :back="{ href: show.url(tenant.id), label: tenant.name }"
    />

    <form class="grid max-w-4xl gap-6 lg:grid-cols-2" @submit.prevent="submit">
        <Panel title="About them">
            <div class="space-y-5">
                <FormText
                    v-model="form.first_name"
                    label="First name"
                    :maxlength="80"
                    autocomplete="off"
                    :error="form.errors.first_name"
                />
                <FormText
                    v-model="form.last_name"
                    label="Last name"
                    optional
                    :maxlength="80"
                    autocomplete="off"
                    :error="form.errors.last_name"
                />
                <FormText
                    v-model="form.phone"
                    label="Mobile"
                    type="tel"
                    inputmode="tel"
                    optional
                    autocomplete="off"
                    :error="form.errors.phone"
                />
                <FormText
                    v-model="form.email"
                    label="Email"
                    type="email"
                    inputmode="email"
                    optional
                    autocomplete="off"
                    :error="form.errors.email"
                />
            </div>
        </Panel>

        <div class="space-y-6">
            <Panel title="Right to rent">
                <div class="space-y-5">
                    <FormText
                        v-model="form.right_to_rent_checked_on"
                        label="Checked on"
                        type="date"
                        :max="today()"
                        optional
                        :error="form.errors.right_to_rent_checked_on"
                    />
                    <FormText
                        v-model="form.right_to_rent_expires_on"
                        label="Their permission runs out on"
                        type="date"
                        optional
                        :error="form.errors.right_to_rent_expires_on"
                    />
                </div>
            </Panel>
            <Panel title="In an emergency">
                <div class="space-y-5">
                    <FormText
                        v-model="form.emergency_name"
                        label="Who to contact"
                        optional
                        autocomplete="off"
                        :error="form.errors.emergency_name"
                    />
                    <FormText
                        v-model="form.emergency_phone"
                        label="Their phone"
                        type="tel"
                        inputmode="tel"
                        optional
                        autocomplete="off"
                        :error="form.errors.emergency_phone"
                    />
                </div>
            </Panel>
        </div>

        <Panel title="Notes" class="lg:col-span-2">
            <FormTextarea
                v-model="form.notes"
                label="Notes"
                sr-label
                :rows="5"
                :maxlength="10000"
                :error="form.errors.notes"
            />
        </Panel>

        <div class="lg:col-span-2">
            <Button
                type="submit"
                class="min-h-12 px-8 text-base"
                :disabled="form.processing"
                >Save changes</Button
            >
        </div>
    </form>
</template>
