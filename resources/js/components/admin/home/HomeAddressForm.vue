<script setup lang="ts">
/* The private address and exact location, and the rougher pin the website shows. */
import { useForm } from '@inertiajs/vue3';
import { MapPin } from '@lucide/vue';
import { computed } from 'vue';
import FormText from '@/components/admin/form/FormText.vue';
import { Button } from '@/components/ui/button';
import { clean } from '@/lib/forms';
import { update } from '@/routes/admin/properties';
import type { HomeDetail } from '@/types';

const props = defineProps<{ home: HomeDetail }>();

const coordinate = (value: number | null) =>
    value === null ? '' : String(value);

const h = props.home;
const form = useForm({
    address_line_1: h.address_line_1 ?? '',
    address_line_2: h.address_line_2 ?? '',
    town: h.town ?? '',
    postcode: h.postcode ?? '',
    lat: coordinate(h.lat),
    lng: coordinate(h.lng),
    location_label: h.location_label ?? '',
    public_lat: coordinate(h.public_lat),
    public_lng: coordinate(h.public_lng),
});

const mapLink = computed(() =>
    form.lat && form.lng
        ? `https://www.openstreetmap.org/?mlat=${form.lat}&mlon=${form.lng}#map=17/${form.lat}/${form.lng}`
        : null,
);

function submit(): void {
    form.transform((data) => clean(data)).put(update.url(h.slug), {
        preserveScroll: true,
    });
}
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <FormText
            v-model="form.address_line_1"
            label="Address"
            :maxlength="160"
            optional
            :error="form.errors.address_line_1"
        />
        <FormText
            v-model="form.address_line_2"
            label="Address, second line"
            sr-label
            optional
            :maxlength="160"
            :error="form.errors.address_line_2"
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
        <p class="text-muted-foreground">
            The full address is private. The website shows an area name and a
            pin a short walk away.
        </p>
        <FormText
            v-model="form.location_label"
            label="Area name on the website"
            optional
            placeholder="Near Clapham Junction station"
            :maxlength="160"
            :error="form.errors.location_label"
        />
        <fieldset class="space-y-3">
            <legend class="font-medium">Exact location (private)</legend>
            <div class="grid gap-5 sm:grid-cols-2">
                <FormText
                    v-model="form.lat"
                    label="Latitude"
                    inputmode="decimal"
                    placeholder="51.4642"
                    optional
                    :error="form.errors.lat"
                />
                <FormText
                    v-model="form.lng"
                    label="Longitude"
                    inputmode="decimal"
                    placeholder="-0.1700"
                    optional
                    :error="form.errors.lng"
                />
            </div>
            <a
                v-if="mapLink"
                :href="mapLink"
                target="_blank"
                rel="noopener"
                class="inline-flex items-center gap-1 text-sm font-medium text-primary underline underline-offset-4"
            >
                <MapPin class="size-4" aria-hidden="true" /> Check it on a map
            </a>
        </fieldset>
        <fieldset class="space-y-3">
            <legend class="font-medium">Pin on the website</legend>
            <p class="text-sm text-muted-foreground">
                A point near the home, not the front door. Leave empty to use a
                point about 150 metres away.
            </p>
            <div class="grid gap-5 sm:grid-cols-2">
                <FormText
                    v-model="form.public_lat"
                    label="Website latitude"
                    inputmode="decimal"
                    optional
                    :error="form.errors.public_lat"
                />
                <FormText
                    v-model="form.public_lng"
                    label="Website longitude"
                    inputmode="decimal"
                    optional
                    :error="form.errors.public_lng"
                />
            </div>
        </fieldset>
        <p class="text-sm text-muted-foreground">
            To find the numbers, right-click the spot on openstreetmap.org and
            choose "Show address", or press and hold it in a phone map app.
        </p>
        <Button type="submit" class="min-h-11" :disabled="form.processing"
            >Save address</Button
        >
    </form>
</template>
