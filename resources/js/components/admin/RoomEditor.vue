<script setup lang="ts">
/* One room in a home let by the room: its details, photos and who lives there. Without a room, it's the "add a room" form. */
import { Link, useForm } from '@inertiajs/vue3';
import { ExternalLink, Pencil } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormMoney from '@/components/admin/form/FormMoney.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PhotoManager from '@/components/admin/PhotoManager.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { money } from '@/lib/format';
import { toneFor } from '@/lib/ui';
import { destroy, store, update } from '@/routes/admin/rooms';
import type { Image, Option } from '@/types';

export type RoomRow = {
    id: number;
    slug: string;
    name: string;
    room_type: string;
    size_sqm: number | null;
    floor: string | null;
    description: string | null;
    features: string[];
    rent_pcm: string | null;
    bills_included: boolean;
    availability: string;
    available_from: string | null;
    sort_order: number;
    tenant: { name: string; url: string } | null;
    photos: Image[];
    publicUrl: string;
};

const props = defineProps<{
    room: RoomRow | null;
    propertySlug: string;
    roomTypes: Option[];
    availability: Option[];
}>();

const emit = defineEmits<{ added: [] }>();

const editing = ref(props.room === null);
const r = props.room;
const form = useForm({
    name: r?.name ?? '',
    room_type: r?.room_type ?? 'double',
    size_sqm: r?.size_sqm ?? null,
    floor: r?.floor ?? '',
    description: r?.description ?? '',
    features: (r?.features ?? []).join('\n'),
    rent_pcm: r?.rent_pcm ?? '',
    bills_included: r?.bills_included ?? false,
    availability: r?.availability ?? 'available',
    available_from: r?.available_from ?? '',
});

const typeLabel = computed(
    () =>
        props.roomTypes.find((t) => t.value === props.room?.room_type)?.label ??
        '',
);
const availabilityLabel = computed(
    () =>
        props.availability.find((a) => a.value === props.room?.availability)
            ?.label ?? '',
);
const rentPence = computed(() =>
    props.room?.rent_pcm ? Math.round(Number(props.room.rent_pcm) * 100) : null,
);

function submit(): void {
    const send = form.transform((data) => ({
        ...data,
        size_sqm: data.size_sqm ? Number(data.size_sqm) : null,
        floor: data.floor.trim() || null,
        description: data.description.trim() || null,
        features: data.features
            .split('\n')
            .map((line) => line.trim())
            .filter(Boolean),
        available_from: data.available_from || null,
    }));

    if (props.room) {
        send.put(update.url(props.room.id), {
            preserveScroll: true,
            onSuccess: () => (editing.value = false),
        });
    } else {
        send.post(store.url(props.propertySlug), {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                emit('added');
            },
        });
    }
}
</script>

<template>
    <article class="rounded-xl border border-border bg-background p-4 sm:p-5">
        <header
            v-if="room"
            class="flex flex-wrap items-start justify-between gap-3"
        >
            <div>
                <h3 class="text-lg font-semibold">{{ room.name }}</h3>
                <p class="text-muted-foreground">
                    {{ typeLabel
                    }}<template v-if="rentPence"
                        >, {{ money(rentPence) }} a month</template
                    ><template v-if="room.bills_included"
                        >, bills included</template
                    >
                </p>
                <p class="mt-2 flex flex-wrap items-center gap-2">
                    <StatusBadge
                        :label="availabilityLabel"
                        :tone="toneFor(room.availability)"
                    />
                    <Link
                        v-if="room.tenant"
                        :href="room.tenant.url"
                        class="font-medium text-primary underline underline-offset-4"
                        >{{ room.tenant.name }}</Link
                    >
                </p>
            </div>
            <div class="flex flex-wrap gap-1">
                <Button
                    v-if="!editing"
                    variant="outline"
                    size="sm"
                    class="min-h-10"
                    @click="editing = true"
                    ><Pencil /> Change</Button
                >
                <Button as-child variant="ghost" size="sm" class="min-h-10">
                    <a :href="room.publicUrl" target="_blank" rel="noopener"
                        ><ExternalLink /> On the website</a
                    >
                </Button>
            </div>
        </header>

        <form
            v-if="editing"
            class="space-y-5"
            :class="room ? 'mt-5 border-t border-border pt-5' : ''"
            @submit.prevent="submit"
        >
            <div class="grid gap-5 sm:grid-cols-2">
                <FormText
                    v-model="form.name"
                    label="Room name"
                    hint="For example: Room 1, or The garden room."
                    :maxlength="120"
                    :error="form.errors.name"
                />
                <FormSelect
                    v-model="form.room_type"
                    label="Type of room"
                    :options="roomTypes"
                    :error="form.errors.room_type"
                />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <FormMoney
                    v-model="form.rent_pcm"
                    label="Rent a month"
                    :error="form.errors.rent_pcm"
                />
                <FormSelect
                    v-model="form.availability"
                    label="Available?"
                    :options="availability"
                    :error="form.errors.availability"
                />
            </div>
            <FormCheck
                v-model="form.bills_included"
                label="Bills are included in the rent"
            />
            <template v-if="room">
                <div class="grid gap-5 sm:grid-cols-3">
                    <FormText
                        v-model="form.available_from"
                        label="Free from"
                        type="date"
                        optional
                        :error="form.errors.available_from"
                    />
                    <FormText
                        :model-value="
                            form.size_sqm === null ? '' : String(form.size_sqm)
                        "
                        label="Size in square metres"
                        inputmode="numeric"
                        optional
                        :error="form.errors.size_sqm"
                        @update:model-value="
                            form.size_sqm = $event ? Number($event) : null
                        "
                    />
                    <FormText
                        v-model="form.floor"
                        label="Floor"
                        optional
                        placeholder="First floor"
                        :maxlength="40"
                        :error="form.errors.floor"
                    />
                </div>
                <FormTextarea
                    v-model="form.description"
                    label="About the room"
                    optional
                    :rows="4"
                    :maxlength="5000"
                    :error="form.errors.description"
                />
                <FormTextarea
                    v-model="form.features"
                    label="What's in the room"
                    hint="One thing per line, like: Double bed, Desk and chair, Built-in wardrobe."
                    optional
                    :rows="4"
                    :error="form.errors.features"
                />
            </template>
            <div class="flex flex-wrap gap-2">
                <Button
                    type="submit"
                    class="min-h-11"
                    :disabled="form.processing"
                    >{{ room ? 'Save room' : 'Add room' }}</Button
                >
                <Button
                    v-if="room"
                    type="button"
                    variant="outline"
                    class="min-h-11"
                    @click="
                        editing = false;
                        form.reset();
                        form.clearErrors();
                    "
                    >Cancel</Button
                >
            </div>
        </form>

        <details v-if="room" class="group mt-4">
            <summary
                class="cursor-pointer font-medium text-primary underline-offset-4 hover:underline"
            >
                Photos of this room ({{ room.photos.length }})
            </summary>
            <div class="mt-4">
                <PhotoManager
                    owner-type="room"
                    :owner-id="room.id"
                    :photos="room.photos"
                    :of="room.name"
                />
            </div>
        </details>

        <footer
            v-if="room && !room.tenant"
            class="mt-4 border-t border-border pt-3"
        >
            <ConfirmButton
                :href="destroy.url(room.id)"
                method="delete"
                :title="`Remove ${room.name}?`"
                description="The room and its photos are removed from the website and from here."
                confirm-label="Remove"
                variant="ghost"
                size="sm"
                danger
                label="Remove this room"
            />
        </footer>
    </article>
</template>
