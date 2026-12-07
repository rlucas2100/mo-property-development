<script setup lang="ts">
/* Book a viewing, either from an enquiry (details filled in) or from scratch. */
import { useForm } from '@inertiajs/vue3';
import { CalendarPlus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { today } from '@/lib/format';
import { store } from '@/routes/admin/viewings';
import type { HomeOption } from '@/types';

const props = withDefaults(
    defineProps<{
        homes: HomeOption[];
        enquiry?: {
            id: number;
            name: string;
            email: string | null;
            phone: string | null;
            propertyId: number | null;
            roomId: number | null;
        } | null;
        variant?: 'default' | 'outline';
    }>(),
    { enquiry: null, variant: 'default' },
);

const open = ref(false);
const form = useForm({
    enquiry_id: props.enquiry?.id ?? null,
    property_id: props.enquiry?.propertyId ?? (null as number | null),
    room_id: props.enquiry?.roomId ?? (null as number | null),
    name: props.enquiry?.name ?? '',
    phone: props.enquiry?.phone ?? '',
    email: props.enquiry?.email ?? '',
    day: '',
    time: '18:00',
    minutes: 30,
    notes: '',
});

const home = computed(
    () => props.homes.find((h) => h.id === form.property_id) ?? null,
);

watch(
    () => form.property_id,
    () => {
        if (!home.value?.rooms.some((r) => r.id === form.room_id)) {
            form.room_id = null;
        }
    },
);

watch(open, (isOpen) => isOpen && form.clearErrors());

/* The server checks one date-and-time field; this form asks for the day and time separately. */
const timeError = computed(
    () => (form.errors as Record<string, string | undefined>).starts_at ?? null,
);

/* Times every quarter of an hour from 8am to 9pm, shown the way people say them. */
const times = Array.from({ length: 53 }, (_, i) => {
    const minutes = 8 * 60 + i * 15;
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    const value = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
    const label = `${h % 12 || 12}${m ? `:${String(m).padStart(2, '0')}` : ''}${h < 12 ? 'am' : 'pm'}`;

    return { value, label };
});

function submit(): void {
    form.transform((data) => ({
        enquiry_id: data.enquiry_id,
        property_id: data.property_id,
        room_id: data.room_id,
        name: data.name,
        phone: data.phone.trim() || null,
        email: data.email.trim() || null,
        starts_at: data.day ? `${data.day} ${data.time}` : null,
        minutes: data.minutes,
        notes: data.notes.trim() || null,
    })).post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button :variant="variant" class="min-h-10"
                ><CalendarPlus /> Book a viewing</Button
            >
        </DialogTrigger>
        <DialogContent class="max-h-[92svh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="text-xl">Book a viewing</DialogTitle>
                <DialogDescription class="text-base"
                    >It goes in the calendar, and you'll get a
                    reminder.</DialogDescription
                >
            </DialogHeader>
            <form id="viewing-form" class="space-y-4" @submit.prevent="submit">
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
                    v-if="home?.letType === 'rooms' && home.rooms.length"
                    v-model="form.room_id"
                    label="Room"
                    optional
                    :options="
                        home.rooms.map((r) => ({ value: r.id, label: r.name }))
                    "
                    placeholder="Any room, or the whole home"
                    :error="form.errors.room_id"
                />
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <FormText
                            v-model="form.day"
                            label="Day"
                            type="date"
                            :min="today()"
                            :error="timeError"
                        />
                    </div>
                    <FormSelect
                        v-model="form.time"
                        label="Time"
                        :options="times"
                    />
                </div>
                <FormSelect
                    v-model="form.minutes"
                    label="How long?"
                    :options="
                        [15, 30, 45, 60].map((m) => ({
                            value: m,
                            label: m === 60 ? 'An hour' : `${m} minutes`,
                        }))
                    "
                />
                <FormText
                    v-model="form.name"
                    label="Their name"
                    :maxlength="120"
                    autocomplete="off"
                    :error="form.errors.name"
                />
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormText
                        v-model="form.phone"
                        label="Their phone"
                        type="tel"
                        inputmode="tel"
                        optional
                        autocomplete="off"
                        :error="form.errors.phone"
                    />
                    <FormText
                        v-model="form.email"
                        label="Their email"
                        type="email"
                        inputmode="email"
                        optional
                        autocomplete="off"
                        :error="form.errors.email"
                    />
                </div>
                <FormText
                    v-model="form.notes"
                    label="Notes"
                    optional
                    :maxlength="255"
                    :error="form.errors.notes"
                />
            </form>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" class="min-h-11">Cancel</Button>
                </DialogClose>
                <Button
                    type="submit"
                    form="viewing-form"
                    class="min-h-11"
                    :disabled="form.processing"
                    >Book it</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
