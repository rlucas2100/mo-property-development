<script setup lang="ts">
/* Adding a home: just enough to start. Rooms, photos and the website text come next, on its edit page. */
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import Panel from '@/components/admin/Panel.vue';
import { Button } from '@/components/ui/button';
import { clean } from '@/lib/forms';
import { store } from '@/routes/admin/properties';
import type { AreaOption, HomeOptions } from '@/types';

const props = defineProps<{ areas: AreaOption[]; options: HomeOptions }>();

const numberOptions = (max: number) =>
    Array.from({ length: max + 1 }, (_, n) => ({ value: n, label: String(n) }));
const areaOptions = computed(() =>
    props.areas.map((a) => ({ value: a.id, label: `${a.name} (${a.region})` })),
);

const form = useForm({
    name: '',
    property_type: 'flat',
    let_type: 'rooms',
    area_id: null as number | null,
    address_line_1: '',
    town: 'London',
    postcode: '',
    bedrooms: 2,
    bathrooms: 1,
    placeholder_art: 'block',
});

function submit(): void {
    form.transform((data) => clean(data)).post(store.url());
}
</script>

<template>
    <form class="max-w-3xl space-y-6" @submit.prevent="submit">
        <Panel>
            <div class="space-y-5">
                <FormText
                    v-model="form.name"
                    label="Name"
                    hint="How it appears on the website, like: Rooms near Clapham Junction."
                    :maxlength="160"
                    :error="form.errors.name"
                />
                <div class="grid gap-5 sm:grid-cols-2">
                    <FormSelect
                        v-model="form.let_type"
                        label="How is it let?"
                        :options="options.letTypes"
                        :error="form.errors.let_type"
                    />
                    <FormSelect
                        v-model="form.property_type"
                        label="Type of home"
                        :options="options.propertyTypes"
                        :error="form.errors.property_type"
                    />
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <FormSelect
                        v-model="form.bedrooms"
                        label="Bedrooms"
                        :options="numberOptions(10)"
                        :error="form.errors.bedrooms"
                    />
                    <FormSelect
                        v-model="form.bathrooms"
                        label="Bathrooms"
                        :options="numberOptions(6)"
                        :error="form.errors.bathrooms"
                    />
                </div>
                <FormSelect
                    v-model="form.area_id"
                    label="Area"
                    :options="areaOptions"
                    placeholder="Choose an area"
                    optional
                    :error="form.errors.area_id"
                />
                <FormText
                    v-model="form.address_line_1"
                    label="First line of the address"
                    optional
                    :maxlength="160"
                    :error="form.errors.address_line_1"
                />
                <div class="grid gap-5 sm:grid-cols-2">
                    <FormText
                        v-model="form.town"
                        label="Town"
                        optional
                        :maxlength="80"
                        :error="form.errors.town"
                    />
                    <FormText
                        v-model="form.postcode"
                        label="Postcode"
                        optional
                        :maxlength="12"
                        :error="form.errors.postcode"
                    />
                </div>
                <FormSelect
                    v-model="form.placeholder_art"
                    label="Drawing to show until there are photos"
                    :options="options.placeholderArt"
                    :error="form.errors.placeholder_art"
                />
            </div>
        </Panel>
        <p class="text-muted-foreground">
            New homes start as drafts. They don't show on the website until you
            put them on it.
        </p>
        <Button
            type="submit"
            class="min-h-12 px-8 text-base"
            :disabled="form.processing"
            >Add home</Button
        >
    </form>
</template>
