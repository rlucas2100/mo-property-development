<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, X } from '@lucide/vue';
import { computed, watch } from 'vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import { Button } from '@/components/ui/button';
import { date, today } from '@/lib/format';
import { track } from '@/lib/statistics';
import { privacy } from '@/routes';
import { store } from '@/routes/enquiries';
import type { Availability } from '@/types';

type Home = {
    id: number;
    name: string;
    letType: 'rooms' | 'whole' | 'short_stay';
    /* Short stays can be booked now: short-stay homes, and whole homes that also take them. */
    shortStays: boolean;
    maxGuests: number | null;
    minNights: number | null;
    area: string | null;
    rooms: { id: number; name: string; availability: Availability }[];
    busy: { start: string; end: string }[];
};
type EnquiryType = 'rent' | 'viewing' | 'short_stay' | 'general';

const props = defineProps<{
    homes: Home[];
    types: { value: EnquiryType; label: string }[];
    landlordsUrl: string | null;
    initial: {
        type: EnquiryType;
        property_id: number | null;
        room_id: number | null;
    };
    started: string;
}>();

const form = useForm({
    type: props.initial.type,
    property_id: props.initial.property_id,
    room_id: props.initial.room_id,
    name: '',
    email: '',
    phone: '',
    message: '',
    move_in_on: '',
    preferred_times: [] as {
        date: string;
        part: 'morning' | 'afternoon' | 'evening';
    }[],
    check_in: '',
    check_out: '',
    guests: 2 as number | null,
    website: '',
    started: props.started,
});

const hints: Record<EnquiryType, string> = {
    rent: 'Ask about a room or home',
    viewing: 'Come and see it',
    short_stay: 'Check dates and book',
    general: 'Anything else',
};
const typeOptions = computed(() =>
    props.types.map((type) => ({ ...type, hint: hints[type.value] })),
);
const shortStay = computed(() => form.type === 'short_stay');
const homeChoices = computed(() =>
    props.homes
        .filter((home) =>
            form.type === 'general'
                ? true
                : shortStay.value
                  ? home.shortStays
                  : home.letType !== 'short_stay',
        )
        .map((home) => ({
            value: home.id,
            label: home.area ? `${home.name}, ${home.area}` : home.name,
        })),
);
const chosen = computed(
    () => props.homes.find((home) => home.id === form.property_id) ?? null,
);
const roomChoices = computed(() =>
    (chosen.value?.rooms ?? []).map((room) => ({
        value: room.id,
        label: `${room.name} (${room.availability.label})`,
    })),
);
const nights = computed(() => {
    if (!form.check_in || !form.check_out) {
        return 0;
    }

    const diff =
        (new Date(form.check_out).getTime() -
            new Date(form.check_in).getTime()) /
        86400000;

    return Math.max(0, Math.round(diff));
});
const clash = computed(() => {
    if (!chosen.value || !form.check_in || !form.check_out) {
        return false;
    }

    return chosen.value.busy.some(
        (busy) => form.check_in < busy.end && form.check_out > busy.start,
    );
});
const tooShort = computed(
    () =>
        shortStay.value &&
        nights.value > 0 &&
        (chosen.value?.minNights ?? 0) > nights.value,
);

watch(
    () => form.type,
    () => {
        if (
            form.property_id &&
            !homeChoices.value.some((home) => home.value === form.property_id)
        ) {
            form.property_id = null;
        }

        if (form.type === 'viewing' && form.preferred_times.length === 0) {
            addTime();
        }
    },
    { immediate: true },
);
watch(
    () => form.property_id,
    () => {
        if (!chosen.value?.rooms.some((room) => room.id === form.room_id)) {
            form.room_id = null;
        }
    },
);

function addTime(): void {
    if (form.preferred_times.length < 3) {
        form.preferred_times.push({ date: '', part: 'afternoon' });
    }
}

let started = false;
function onFirstInput(): void {
    if (!started) {
        started = true;
        track('enquiry_start');
    }
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        move_in_on:
            data.type === 'rent' && data.move_in_on ? data.move_in_on : null,
        preferred_times:
            data.type === 'viewing'
                ? data.preferred_times.filter((time) => time.date)
                : [],
        check_in: shortStay.value ? data.check_in : null,
        check_out: shortStay.value ? data.check_out : null,
        guests: shortStay.value ? data.guests : null,
    })).post(store.url(), { preserveScroll: true });
}

const firstError = computed(() => Object.values(form.errors)[0] ?? null);
</script>

<template>
    <Head title="Enquire" />

    <div class="mx-auto max-w-3xl px-4 pt-12 sm:px-6 lg:pt-16">
        <h1
            class="font-display text-[2.75rem] leading-tight font-semibold text-tyrian-800 sm:text-[3.5rem] dark:text-white"
        >
            Get in touch
        </h1>
        <p class="mt-3 text-lg text-muted-foreground">
            Ask about a room, book a viewing or check dates for a short stay. We
            usually reply within a day.
        </p>
        <p v-if="landlordsUrl" class="mt-3 text-muted-foreground">
            Own a home you'd like us to let or look after?
            <Link
                :href="landlordsUrl"
                class="font-medium text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                >Read our page for landlords</Link
            >.
        </p>

        <form
            class="mt-10 space-y-10"
            novalidate
            @submit.prevent="submit"
            @input.once="onFirstInput"
        >
            <p
                v-if="firstError"
                role="alert"
                class="rounded-xl border border-destructive/30 bg-bad-soft px-4 py-3 font-medium text-bad"
            >
                Please check the form: {{ firstError }}
            </p>

            <ChoiceGroup
                v-model="form.type"
                legend="What can we help with?"
                :options="typeOptions"
            />

            <fieldset class="space-y-5">
                <legend class="text-xl font-semibold">The home</legend>
                <FormSelect
                    v-model="form.property_id"
                    label="Which home?"
                    :options="homeChoices"
                    :placeholder="
                        form.type === 'general'
                            ? 'Not about a home'
                            : 'Not sure yet'
                    "
                    :error="form.errors.property_id"
                />
                <FormSelect
                    v-if="roomChoices.length && !shortStay"
                    v-model="form.room_id"
                    label="Which room?"
                    :options="roomChoices"
                    placeholder="Any room"
                    optional
                    :error="form.errors.room_id"
                />

                <FormText
                    v-if="form.type === 'rent'"
                    v-model="form.move_in_on"
                    label="When would you like to move in?"
                    type="date"
                    :min="today()"
                    optional
                    :error="form.errors.move_in_on"
                />

                <div v-if="form.type === 'viewing'" class="space-y-3">
                    <p class="font-medium">When could you come?</p>
                    <p class="-mt-2 text-sm text-muted-foreground">
                        Give up to three times and we'll confirm one.
                    </p>
                    <div
                        v-for="(time, index) in form.preferred_times"
                        :key="index"
                        class="flex flex-wrap items-end gap-3 rounded-xl border border-border bg-card p-3"
                    >
                        <div class="min-w-40 flex-1">
                            <FormText
                                v-model="time.date"
                                :label="`Day ${index + 1}`"
                                type="date"
                                :min="today()"
                                :error="
                                    (form.errors as Record<string, string>)[
                                        `preferred_times.${index}.date`
                                    ]
                                "
                            />
                        </div>
                        <div class="min-w-40 flex-1">
                            <FormSelect
                                v-model="time.part"
                                :label="`Time of day ${index + 1}`"
                                :options="[
                                    { value: 'morning', label: 'Morning' },
                                    { value: 'afternoon', label: 'Afternoon' },
                                    { value: 'evening', label: 'Evening' },
                                ]"
                            />
                        </div>
                        <Button
                            v-if="form.preferred_times.length > 1"
                            type="button"
                            variant="ghost"
                            size="icon"
                            class="size-11"
                            :aria-label="`Remove day ${index + 1}`"
                            @click="form.preferred_times.splice(index, 1)"
                            ><X
                        /></Button>
                    </div>
                    <Button
                        v-if="form.preferred_times.length < 3"
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        @click="addTime"
                        ><Plus /> Add another time</Button
                    >
                </div>

                <div v-if="shortStay" class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <FormText
                            v-model="form.check_in"
                            label="Arriving"
                            type="date"
                            :min="today()"
                            :error="form.errors.check_in"
                        />
                        <FormText
                            v-model="form.check_out"
                            label="Leaving"
                            type="date"
                            :min="form.check_in || today()"
                            :error="form.errors.check_out"
                        />
                        <FormText
                            v-model.number="form.guests"
                            label="Guests"
                            type="number"
                            inputmode="numeric"
                            :min="1"
                            :max="chosen?.maxGuests ?? 16"
                            :error="form.errors.guests"
                        />
                    </div>
                    <p v-if="nights" class="font-medium">
                        {{ nights }} {{ nights === 1 ? 'night' : 'nights' }}
                    </p>
                    <p
                        v-if="clash"
                        role="alert"
                        class="rounded-lg bg-warn-soft px-4 py-3 text-warn"
                    >
                        Some of those nights are already booked. Please pick
                        other dates, or send the enquiry and we'll suggest the
                        nearest free dates.
                    </p>
                    <p
                        v-if="tooShort"
                        class="rounded-lg bg-warn-soft px-4 py-3 text-warn"
                    >
                        This home needs a stay of at least
                        {{ chosen?.minNights }} nights.
                    </p>
                    <div
                        v-if="chosen?.busy.length"
                        class="text-sm text-muted-foreground"
                    >
                        <p class="font-medium text-foreground">
                            Already booked
                        </p>
                        <ul class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
                            <li
                                v-for="busy in chosen.busy.slice(0, 10)"
                                :key="busy.start"
                            >
                                {{ date(busy.start, 'day') }} to
                                {{ date(busy.end, 'day') }}
                            </li>
                        </ul>
                    </div>
                </div>
            </fieldset>

            <fieldset class="space-y-5">
                <legend class="text-xl font-semibold">About you</legend>
                <FormText
                    v-model="form.name"
                    label="Your name"
                    autocomplete="name"
                    required
                    :error="form.errors.name"
                />
                <div class="grid gap-5 sm:grid-cols-2">
                    <FormText
                        v-model="form.email"
                        label="Email address"
                        type="email"
                        inputmode="email"
                        autocomplete="email"
                        required
                        :error="form.errors.email"
                    />
                    <FormText
                        v-model="form.phone"
                        label="Phone number"
                        type="tel"
                        inputmode="tel"
                        autocomplete="tel"
                        optional
                        :error="form.errors.phone"
                    />
                </div>
                <FormTextarea
                    v-model="form.message"
                    :label="
                        form.type === 'general'
                            ? 'Your question'
                            : 'Anything else we should know?'
                    "
                    :optional="form.type !== 'general'"
                    :rows="5"
                    :maxlength="3000"
                    :hint="
                        form.type === 'rent'
                            ? 'For example who would be moving in, and how long you would like to stay.'
                            : null
                    "
                    :error="form.errors.message"
                />
            </fieldset>

            <div class="hidden" aria-hidden="true">
                <label
                    >Leave this empty
                    <input
                        v-model="form.website"
                        type="text"
                        tabindex="-1"
                        autocomplete="off"
                /></label>
            </div>

            <div class="space-y-4 border-t border-border pt-8">
                <Button
                    type="submit"
                    class="min-h-12 px-8 text-base"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Sending' : 'Send my enquiry' }}
                </Button>
                <p class="text-sm text-muted-foreground">
                    We only use your details to reply to you. Read our
                    <Link
                        :href="privacy.url()"
                        class="underline underline-offset-4"
                        >privacy notice</Link
                    >.
                </p>
            </div>
        </form>
    </div>
</template>
