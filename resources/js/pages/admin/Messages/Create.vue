<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import { Button } from '@/components/ui/button';
import { index, store } from '@/routes/admin/messages';
import type { HomeOption, Option, TenantOption } from '@/types';

const props = defineProps<{
    tenants: TenantOption[];
    homes: HomeOption[];
    channels: Option[];
    initial: { tenant_id: number | null };
}>();

const startTenant =
    props.tenants.find((t) => t.id === props.initial.tenant_id) ?? null;

const form = useForm({
    body: '',
    channel: 'sms',
    tenant_id: startTenant?.id ?? (null as number | null),
    property_id: startTenant?.propertyId ?? (null as number | null),
    from_name: '',
    from_contact: '',
    received_at: '',
});

const tenantOptions = computed(() =>
    props.tenants.map((t) => ({
        value: t.id,
        label: t.place ? `${t.name} (${t.place})` : t.name,
    })),
);
const homeOptions = computed(() =>
    props.homes.map((h) => ({ value: h.id, label: h.name })),
);
const now = () => {
    const d = new Date();
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());

    return d.toISOString().slice(0, 16);
};

// Picking a tenant fills in their home.
watch(
    () => form.tenant_id,
    (id) => {
        const tenant = props.tenants.find((t) => t.id === id);

        if (tenant?.propertyId) {
            form.property_id = tenant.propertyId;
        }
    },
);

function submit(): void {
    form.transform((data) => ({
        ...data,
        from_name: data.tenant_id ? null : data.from_name || null,
        from_contact: data.tenant_id ? null : data.from_contact || null,
        received_at: data.received_at || null,
    })).post(store.url());
}
</script>

<template>
    <PageHeader
        title="Add a message"
        description="Paste in a text, WhatsApp or email, or type up a phone call. You'll get a short version and ready-made replies."
        :back="{ href: index.url(), label: 'Messages' }"
    />

    <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
        <Panel class="lg:col-span-2">
            <FormTextarea
                v-model="form.body"
                label="The message"
                hint="Paste the whole thing. Long is fine."
                :rows="14"
                :maxlength="20000"
                :error="form.errors.body"
            />
        </Panel>

        <div class="space-y-6">
            <Panel>
                <div class="space-y-5">
                    <ChoiceGroup
                        v-model="form.channel"
                        legend="How did it arrive?"
                        :options="channels"
                        :columns="2"
                    />
                    <FormSelect
                        v-model="form.tenant_id"
                        label="Who is it from?"
                        :options="tenantOptions"
                        placeholder="Someone who isn't a tenant"
                        :error="form.errors.tenant_id"
                    />
                    <template v-if="!form.tenant_id">
                        <FormText
                            v-model="form.from_name"
                            label="Their name"
                            optional
                            autocomplete="off"
                            :error="form.errors.from_name"
                        />
                        <FormText
                            v-model="form.from_contact"
                            label="Their phone or email"
                            optional
                            autocomplete="off"
                            :error="form.errors.from_contact"
                        />
                    </template>
                    <FormSelect
                        v-model="form.property_id"
                        label="Which home is it about?"
                        :options="homeOptions"
                        placeholder="Not about a home"
                        optional
                        :error="form.errors.property_id"
                    />
                    <FormText
                        v-model="form.received_at"
                        label="When did it arrive?"
                        type="datetime-local"
                        :max="now()"
                        hint="Leave empty if it has just arrived."
                        optional
                        :error="form.errors.received_at"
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
                        : 'Save and make the short version'
                }}
            </Button>
        </div>
    </form>
</template>
