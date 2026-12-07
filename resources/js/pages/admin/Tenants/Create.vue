<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Inbox } from '@lucide/vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import TenancyFields from '@/components/admin/TenancyFields.vue';
import { Button } from '@/components/ui/button';
import { today } from '@/lib/format';
import { index, store } from '@/routes/admin/tenants';
import type { HomeOption, Option } from '@/types';

const props = defineProps<{
    homes: HomeOption[];
    options: { depositSchemes: Option[]; tenancyStatuses: Option[] };
    initial: {
        property_id: number | null;
        room_id: number | null;
        enquiry_id: number | null;
        first_name: string | null;
        last_name: string | null;
        email: string | null;
        phone: string | null;
        starts_on: string | null;
    };
    fromEnquiry: { id: number; name: string; url: string } | null;
}>();

const startHome = props.homes.find((h) => h.id === props.initial.property_id);

const form = useForm({
    first_name: props.initial.first_name ?? '',
    last_name: props.initial.last_name ?? '',
    email: props.initial.email ?? '',
    phone: props.initial.phone ?? '',
    emergency_name: '',
    emergency_phone: '',
    right_to_rent_checked_on: '',
    right_to_rent_expires_on: '',
    notes: '',
    add_tenancy: true,
    enquiry_id: props.initial.enquiry_id,
    property_id: props.initial.property_id,
    room_id: props.initial.room_id,
    other_tenants: '',
    starts_on: props.initial.starts_on ?? today(),
    ends_on: '',
    rent_amount: '',
    rent_frequency: 'monthly' as 'monthly' | 'weekly',
    rent_due_day: 1,
    bills_included: startHome?.letType === 'rooms',
    deposit_amount: '',
});

function submit(): void {
    form.transform((data) => {
        const blank = (value: string) => value.trim() || null;

        return {
            ...data,
            last_name: blank(data.last_name),
            email: blank(data.email),
            phone: blank(data.phone),
            emergency_name: blank(data.emergency_name),
            emergency_phone: blank(data.emergency_phone),
            right_to_rent_checked_on: data.right_to_rent_checked_on || null,
            right_to_rent_expires_on: data.right_to_rent_expires_on || null,
            notes: blank(data.notes),
            other_tenants: blank(data.other_tenants),
            ends_on: data.ends_on || null,
            deposit_amount: data.deposit_amount || null,
        };
    }).post(store.url());
}
</script>

<template>
    <PageHeader
        title="Add a tenant"
        description="Their details, and the room or home they're moving into."
        :back="{ href: index.url(), label: 'Tenants' }"
    />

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

    <form class="grid gap-6 lg:grid-cols-5" @submit.prevent="submit">
        <div class="space-y-6 lg:col-span-2">
            <Panel title="About them">
                <div class="space-y-5">
                    <div
                        class="grid gap-5 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2"
                    >
                        <FormText
                            v-model="form.first_name"
                            label="First name"
                            autocomplete="off"
                            :maxlength="80"
                            :error="form.errors.first_name"
                        />
                        <FormText
                            v-model="form.last_name"
                            label="Last name"
                            optional
                            autocomplete="off"
                            :maxlength="80"
                            :error="form.errors.last_name"
                        />
                    </div>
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

            <Panel
                title="Right to rent"
                description="Check their ID before they move in, and keep a copy."
            >
                <div class="space-y-5">
                    <FormText
                        v-model="form.right_to_rent_checked_on"
                        label="Checked on"
                        type="date"
                        optional
                        :max="today()"
                        :error="form.errors.right_to_rent_checked_on"
                    />
                    <FormText
                        v-model="form.right_to_rent_expires_on"
                        label="Their permission runs out on"
                        type="date"
                        optional
                        hint="Only for time-limited visas. You'll be reminded to check again."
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
                    <FormTextarea
                        v-model="form.notes"
                        label="Notes"
                        optional
                        :rows="3"
                        :maxlength="10000"
                        :error="form.errors.notes"
                    />
                </div>
            </Panel>
        </div>

        <div class="space-y-6 lg:col-span-3">
            <Panel title="Their tenancy">
                <FormCheck
                    v-model="form.add_tenancy"
                    label="Add their tenancy now"
                    hint="Untick to just save their details for later."
                />
                <div
                    v-if="form.add_tenancy"
                    class="mt-6 border-t border-border pt-6"
                >
                    <TenancyFields
                        :form="form"
                        :homes="homes"
                        :options="options"
                        mode="short"
                    />
                </div>
            </Panel>

            <Button
                type="submit"
                class="min-h-12 w-full text-base"
                :disabled="form.processing"
            >
                {{
                    form.processing
                        ? 'Saving'
                        : form.add_tenancy
                          ? 'Save and open the move-in checklist'
                          : 'Save tenant'
                }}
            </Button>
        </div>
    </form>
</template>
