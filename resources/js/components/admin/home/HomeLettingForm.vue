<script setup lang="ts">
/* Rent or nightly prices, bills and availability. A home let by the room sets rent on each room instead. */
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormMoney from '@/components/admin/form/FormMoney.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import { Button } from '@/components/ui/button';
import { clean } from '@/lib/forms';
import { update } from '@/routes/admin/properties';
import type { HomeDetail, HomeOptions } from '@/types';

const props = defineProps<{ home: HomeDetail; options: HomeOptions }>();

const h = props.home;
const form = useForm({
    rent_pcm: h.rent_pcm ?? '',
    nightly_from: h.nightly_from ?? '',
    min_nights: h.min_nights ? String(h.min_nights) : '',
    max_guests: h.max_guests ? String(h.max_guests) : '',
    bills_included: h.bills_included,
    bills_note: h.bills_note ?? '',
    availability: h.availability,
    available_from: h.available_from ?? '',
});

/* Short stays only, or a whole home that also takes them. */
const nightly = computed(
    () => props.home.let_type === 'short_stay' || props.home.flexible,
);

function submit(): void {
    form.transform((data) => clean(data)).put(update.url(h.slug), {
        preserveScroll: true,
    });
}
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <FormMoney
            v-if="home.let_type === 'whole'"
            v-model="form.rent_pcm"
            label="Rent a month"
            :error="form.errors.rent_pcm"
        />
        <p v-if="home.flexible" class="text-muted-foreground">
            Short stays can be booked while it isn't let by the month. When
            someone rents it by the month, set "Available?" to Let.
        </p>
        <div v-if="nightly" class="grid gap-5 sm:grid-cols-3">
            <FormMoney
                v-model="form.nightly_from"
                label="Price a night, from"
                :error="form.errors.nightly_from"
            />
            <FormText
                v-model="form.min_nights"
                label="Shortest stay, in nights"
                inputmode="numeric"
                optional
                :error="form.errors.min_nights"
            />
            <FormText
                v-model="form.max_guests"
                label="Most guests"
                inputmode="numeric"
                optional
                :error="form.errors.max_guests"
            />
        </div>
        <p v-if="home.let_type === 'rooms'" class="text-muted-foreground">
            Each room has its own rent. Set it in the Rooms section below.
        </p>

        <template v-if="home.let_type !== 'short_stay'">
            <FormCheck
                v-model="form.bills_included"
                label="Bills are included in the rent"
            />
            <FormText
                v-model="form.bills_note"
                label="Which bills are included?"
                optional
                placeholder="Gas, electricity, water, wifi and council tax"
                :maxlength="200"
                :error="form.errors.bills_note"
            />
        </template>
        <div class="grid gap-5 sm:grid-cols-2">
            <FormSelect
                v-model="form.availability"
                label="Available?"
                :options="options.availability"
                :error="form.errors.availability"
            />
            <FormText
                v-model="form.available_from"
                label="Free from"
                type="date"
                optional
                :error="form.errors.available_from"
            />
        </div>
        <Button type="submit" class="min-h-11" :disabled="form.processing"
            >Save</Button
        >
    </form>
</template>
