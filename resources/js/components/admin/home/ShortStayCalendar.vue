<script setup lang="ts">
/* A short-stay home's Airbnb calendar links, and London's 90-night limit. */
import { useForm } from '@inertiajs/vue3';
import { AlertTriangle, CalendarSync, Copy } from '@lucide/vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormText from '@/components/admin/form/FormText.vue';
import { Button } from '@/components/ui/button';
import { copyText } from '@/lib/clipboard';
import { relative } from '@/lib/format';
import { clean } from '@/lib/forms';
import { calendarSync, update } from '@/routes/admin/properties';
import type { HomeDetail } from '@/types';

const props = defineProps<{ home: HomeDetail }>();

const form = useForm({
    ical_url: props.home.ical_url ?? '',
    listing_url: props.home.listing_url ?? '',
});

function submit(): void {
    form.transform((data) => clean(data)).put(update.url(props.home.slug), {
        preserveScroll: true,
    });
}
</script>

<template>
    <div class="space-y-6">
        <div
            v-if="home.shortLets?.applies"
            class="flex gap-3 rounded-xl border px-5 py-4"
            :class="{
                'border-bad/30 bg-bad-soft text-bad':
                    home.shortLets.level === 'over',
                'border-warn/30 bg-warn-soft text-warn':
                    home.shortLets.level === 'close',
                'border-border bg-muted/40': home.shortLets.level === 'fine',
            }"
        >
            <AlertTriangle
                v-if="home.shortLets.level !== 'fine'"
                class="mt-0.5 size-5 shrink-0"
                aria-hidden="true"
            />
            <p>
                In London, a home can be let for short stays for up to
                {{ home.shortLets.limit }} nights a year without planning
                permission.
                <strong>{{ home.shortLets.nights }} nights</strong> booked this
                year,
                {{
                    home.shortLets.left > 0
                        ? `${home.shortLets.left} left`
                        : 'none left'
                }}.
            </p>
        </div>

        <form class="space-y-5" @submit.prevent="submit">
            <FormText
                v-model="form.ical_url"
                label="Airbnb calendar link"
                type="url"
                optional
                hint="In Airbnb: Calendar, Availability, Connect calendars, Export calendar. Bookings are fetched every hour."
                :error="form.errors.ical_url"
            />
            <FormText
                v-model="form.listing_url"
                label="Airbnb listing link"
                type="url"
                optional
                :error="form.errors.listing_url"
            />
            <div class="flex flex-wrap items-center gap-3">
                <Button
                    type="submit"
                    class="min-h-11"
                    :disabled="form.processing"
                    >Save links</Button
                >
                <ConfirmButton
                    v-if="home.ical_url"
                    :href="calendarSync.url(home.slug)"
                    method="post"
                    title="Fetch bookings now?"
                    description="New, changed and cancelled Airbnb bookings are copied here."
                    confirm-label="Fetch now"
                    variant="outline"
                >
                    <CalendarSync /> Fetch bookings now
                </ConfirmButton>
                <span
                    v-if="home.ical_synced_at"
                    class="text-sm text-muted-foreground"
                    >Last fetched {{ relative(home.ical_synced_at) }}</span
                >
            </div>
        </form>

        <div class="rounded-xl border border-border p-4">
            <p class="font-medium">
                Block dates on Airbnb that are booked here
            </p>
            <p class="mt-1 text-sm text-muted-foreground">
                Copy this link into Airbnb's "Import calendar". Stays you add
                here then block those dates on Airbnb.
            </p>
            <Button
                variant="outline"
                size="sm"
                class="mt-3 min-h-10"
                @click="
                    copyText(home.availabilityFeedUrl, 'Calendar link copied.')
                "
            >
                <Copy /> Copy calendar link
            </Button>
        </div>
    </div>
</template>
