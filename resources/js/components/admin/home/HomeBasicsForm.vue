<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import { Button } from '@/components/ui/button';
import { clean } from '@/lib/forms';
import { update } from '@/routes/admin/properties';
import type { AreaOption, HomeDetail, HomeOptions } from '@/types';

const props = defineProps<{
    home: HomeDetail;
    areas: AreaOption[];
    options: HomeOptions;
}>();

const numberOptions = (max: number) =>
    Array.from({ length: max + 1 }, (_, n) => ({ value: n, label: String(n) }));
const letters = (list: string) =>
    list.split('').map((v) => ({ value: v, label: v }));
const areaOptions = computed(() =>
    props.areas.map((a) => ({ value: a.id, label: `${a.name} (${a.region})` })),
);

const h = props.home;
const form = useForm({
    name: h.name,
    property_type: h.property_type,
    // "flexible": a whole home that also takes short stays.
    let_type: (h.let_type === 'whole' && h.flexible
        ? 'flexible'
        : h.let_type) as string,
    area_id: h.area_id,
    building: h.building ?? '',
    bedrooms: h.bedrooms,
    bathrooms: h.bathrooms,
    receptions: h.receptions,
    floor_area_sqm: h.floor_area_sqm ? String(h.floor_area_sqm) : '',
    floor_level: h.floor_level ?? '',
    has_lift: h.has_lift,
    outdoor_space: h.outdoor_space ?? '',
    furnished: h.furnished,
    has_gas: h.has_gas,
    council: h.council ?? '',
    council_tax_band: h.council_tax_band,
    epc_rating: h.epc_rating,
});

function submit(): void {
    form.transform((data) => clean(data)).put(update.url(h.slug), {
        preserveScroll: true,
    });
}
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <FormText
            v-model="form.name"
            label="Name"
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
                v-model="form.area_id"
                label="Area"
                :options="areaOptions"
                placeholder="Choose an area"
                optional
                :error="form.errors.area_id"
            />
            <FormText
                v-model="form.building"
                label="Building"
                optional
                hint="For example: 1930s council block."
                :maxlength="80"
                :error="form.errors.building"
            />
        </div>
        <div class="grid gap-5 sm:grid-cols-3">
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
            <FormSelect
                v-model="form.receptions"
                label="Living rooms"
                :options="numberOptions(4)"
                :error="form.errors.receptions"
            />
        </div>
        <div class="grid gap-5 sm:grid-cols-3">
            <FormText
                v-model="form.floor_area_sqm"
                label="Size in square metres"
                inputmode="numeric"
                optional
                :error="form.errors.floor_area_sqm"
            />
            <FormText
                v-model="form.floor_level"
                label="Floor"
                optional
                placeholder="Third floor"
                :maxlength="40"
                :error="form.errors.floor_level"
            />
            <FormText
                v-model="form.outdoor_space"
                label="Outdoor space"
                optional
                placeholder="Balcony"
                :maxlength="80"
                :error="form.errors.outdoor_space"
            />
        </div>
        <div class="grid gap-5 sm:grid-cols-3">
            <FormSelect
                v-model="form.furnished"
                label="Furniture"
                :options="options.furnished"
                :error="form.errors.furnished"
            />
            <FormSelect
                v-model="form.epc_rating"
                label="Energy rating (EPC)"
                optional
                placeholder="Not known"
                :options="letters('ABCDEFG')"
                :error="form.errors.epc_rating"
            />
            <FormSelect
                v-model="form.council_tax_band"
                label="Council tax band"
                optional
                placeholder="Not known"
                :options="letters('ABCDEFGH')"
                :error="form.errors.council_tax_band"
            />
        </div>
        <FormText
            v-model="form.council"
            label="Council"
            optional
            placeholder="Wandsworth"
            :maxlength="80"
            :error="form.errors.council"
        />
        <div class="space-y-3">
            <FormCheck v-model="form.has_lift" label="There's a lift" />
            <FormCheck
                v-model="form.has_gas"
                label="There's a gas supply"
                hint="If so, a gas safety certificate is needed every year."
            />
        </div>
        <Button type="submit" class="min-h-11" :disabled="form.processing"
            >Save the basics</Button
        >
    </form>
</template>
