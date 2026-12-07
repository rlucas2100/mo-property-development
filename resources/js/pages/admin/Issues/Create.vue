<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import PhotoPicker from '@/components/PhotoPicker.vue';
import { Button } from '@/components/ui/button';
import { index, store } from '@/routes/admin/issues';
import type {
    ContactOption,
    HintedOption,
    HomeOption,
    Option,
    TenancyOption,
} from '@/types';

const props = defineProps<{
    homes: HomeOption[];
    tenancies: TenancyOption[];
    contacts: ContactOption[];
    options: {
        repairCategories: Option[];
        complaintCategories: Option[];
        priorities: HintedOption[];
        statuses: Option[];
        sources: Option[];
    };
    initial: {
        kind: 'repair' | 'complaint';
        property_id: number | null;
        tenancy_id: number | null;
    };
}>();

const form = useForm({
    kind: props.initial.kind,
    tenancy_id: props.initial.tenancy_id,
    property_id: props.initial.property_id,
    room_id: null as number | null,
    reporter_name: '',
    reporter_phone: '',
    source: 'phone',
    category: null as string | null,
    title: '',
    description: '',
    location: '',
    access_notes: '',
    priority: '',
    contact_id: null as number | null,
    scheduled_for: '',
    photos: [] as File[],
});

const isRepair = computed(() => form.kind === 'repair');
const categories = computed(() =>
    isRepair.value
        ? props.options.repairCategories
        : props.options.complaintCategories,
);
const rooms = computed(
    () => props.homes.find((h) => h.id === form.property_id)?.rooms ?? [],
);
const priorities = computed(() => [
    {
        value: '',
        label: 'Work it out for me',
        hint: 'From the words in the description',
    },
    ...props.options.priorities,
]);
const photoError = computed(
    () =>
        Object.entries(form.errors).find(([key]) =>
            key.startsWith('photos'),
        )?.[1] ?? null,
);

watch(
    () => form.kind,
    () => (form.category = null),
);
watch(
    () => form.tenancy_id,
    (id) => {
        const tenancy = props.tenancies.find((t) => t.id === id);

        if (tenancy) {
            form.property_id = tenancy.propertyId;
            form.room_id = tenancy.roomId;
        }
    },
);

function submit(): void {
    form.transform((data) => ({
        ...data,
        priority: data.priority || null,
        scheduled_for: data.scheduled_for || null,
        reporter_name: data.tenancy_id ? null : data.reporter_name || null,
        reporter_phone: data.tenancy_id ? null : data.reporter_phone || null,
    })).post(store.url(), { forceFormData: true });
}
</script>

<template>
    <PageHeader
        :title="isRepair ? 'Add a repair' : 'Log a complaint'"
        description="Write it down once, then track it until it's sorted."
        :back="{ href: index.url(), label: 'Repairs and complaints' }"
    />

    <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
        <div class="space-y-6 lg:col-span-2">
            <Panel title="What's wrong">
                <div class="space-y-5">
                    <ChoiceGroup
                        v-model="form.kind"
                        legend="Is it a repair or a complaint?"
                        :options="[
                            {
                                value: 'repair',
                                label: 'Something needs fixing',
                            },
                            { value: 'complaint', label: 'A complaint' },
                        ]"
                    />
                    <FormSelect
                        v-model="form.category"
                        label="What is it about?"
                        :options="categories"
                        placeholder="Choose one"
                        :error="form.errors.category"
                    />
                    <FormText
                        v-model="form.title"
                        label="Short title"
                        placeholder="For example: kitchen tap dripping"
                        :maxlength="200"
                        :error="form.errors.title"
                    />
                    <FormTextarea
                        v-model="form.description"
                        label="What happened?"
                        hint="Paste the tenant's words if you have them."
                        :rows="7"
                        :maxlength="10000"
                        :error="form.errors.description"
                    />
                    <FormText
                        v-model="form.location"
                        label="Where in the home?"
                        placeholder="For example: bathroom, under the sink"
                        optional
                        :maxlength="120"
                        :error="form.errors.location"
                    />
                </div>
            </Panel>

            <Panel title="How urgent is it?">
                <ChoiceGroup
                    v-model="form.priority"
                    legend="How urgent is it?"
                    :options="priorities"
                    :columns="2"
                />
                <p
                    v-if="form.errors.priority"
                    class="mt-2 text-sm font-medium text-destructive"
                >
                    {{ form.errors.priority }}
                </p>
            </Panel>

            <Panel title="Photos">
                <PhotoPicker
                    v-model="form.photos"
                    :max="8"
                    :error="photoError"
                />
            </Panel>
        </div>

        <div class="space-y-6">
            <Panel title="Who and where">
                <div class="space-y-5">
                    <FormSelect
                        v-model="form.tenancy_id"
                        label="Which tenant?"
                        :options="
                            tenancies.map((t) => ({
                                value: t.id,
                                label: t.label,
                            }))
                        "
                        placeholder="Not a tenant, or not sure"
                        :error="form.errors.tenancy_id"
                    />
                    <template v-if="!form.tenancy_id">
                        <FormText
                            v-model="form.reporter_name"
                            label="Who reported it?"
                            optional
                            :error="form.errors.reporter_name"
                        />
                        <FormText
                            v-model="form.reporter_phone"
                            label="Their phone number"
                            type="tel"
                            inputmode="tel"
                            optional
                            :error="form.errors.reporter_phone"
                        />
                    </template>
                    <FormSelect
                        v-model="form.property_id"
                        label="Home"
                        :options="
                            homes.map((h) => ({ value: h.id, label: h.name }))
                        "
                        placeholder="Choose a home"
                        :error="form.errors.property_id"
                    />
                    <FormSelect
                        v-if="rooms.length"
                        v-model="form.room_id"
                        label="Room"
                        :options="
                            rooms.map((r) => ({ value: r.id, label: r.name }))
                        "
                        placeholder="The whole home or shared areas"
                        optional
                        :error="form.errors.room_id"
                    />
                    <FormSelect
                        v-model="form.source"
                        label="How was it reported?"
                        :options="options.sources"
                        :error="form.errors.source"
                    />
                    <FormTextarea
                        v-model="form.access_notes"
                        label="Getting in"
                        hint="Best times, keys, pets, anything the repairer should know."
                        optional
                        :rows="3"
                        :maxlength="2000"
                        :error="form.errors.access_notes"
                    />
                </div>
            </Panel>

            <Panel
                v-if="isRepair"
                title="Getting it fixed"
                description="You can fill this in later."
            >
                <div class="space-y-5">
                    <FormSelect
                        v-model="form.contact_id"
                        label="Who will fix it?"
                        :options="
                            contacts.map((c) => ({
                                value: c.id,
                                label: c.trade
                                    ? `${c.name} (${c.trade})`
                                    : c.name,
                            }))
                        "
                        placeholder="Not decided yet"
                        optional
                        :error="form.errors.contact_id"
                    />
                    <FormText
                        v-model="form.scheduled_for"
                        label="Booked in for"
                        type="datetime-local"
                        optional
                        :error="form.errors.scheduled_for"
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
                        : isRepair
                          ? 'Save the repair'
                          : 'Save the complaint'
                }}
            </Button>
        </div>
    </form>
</template>
