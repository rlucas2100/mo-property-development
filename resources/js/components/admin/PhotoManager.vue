<script setup lang="ts">
/*
 * Photos for a home or a room: add, describe, put in order and remove.
 * Order is changed with buttons rather than dragging, so it works by
 * keyboard and on a phone. The first photo is the main one.
 */
import { router } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, ImagePlus, Trash2 } from '@lucide/vue';
import { reactive, ref, watch } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import { Button } from '@/components/ui/button';
import { fieldClass } from '@/lib/ui';
import { destroy, reorder, store, update } from '@/routes/admin/photos';
import type { Image } from '@/types';

const props = withDefaults(
    defineProps<{
        ownerType: 'property' | 'room';
        ownerId: number;
        photos: Image[];
        /** What the photos are of, for labels: "the home", "Room 1". */
        of?: string;
    }>(),
    { of: 'the home' },
);

const uploading = ref(false);
const progress = ref<number | null>(null);
const error = ref<string | null>(null);
const input = ref<HTMLInputElement | null>(null);

/* Descriptions being typed, by photo id. */
const alts = reactive<Record<number, string>>({});
watch(
    () => props.photos,
    (photos) => photos.forEach((p) => (alts[p.id] = p.alt ?? '')),
    { immediate: true },
);

function upload(event: Event): void {
    const files = Array.from((event.target as HTMLInputElement).files ?? []);

    if (!files.length) {
        return;
    }

    error.value = null;
    router.post(
        store.url(),
        { owner_type: props.ownerType, owner_id: props.ownerId, photos: files },
        {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => (uploading.value = true),
            onProgress: (p) => (progress.value = p?.percentage ?? null),
            onError: (errors) =>
                (error.value =
                    Object.values(errors)[0] ??
                    'The photos could not be added.'),
            onFinish: () => {
                uploading.value = false;
                progress.value = null;

                if (input.value) {
                    input.value.value = '';
                }
            },
        },
    );
}

function move(index: number, by: -1 | 1): void {
    const ids = props.photos.map((p) => p.id);
    const [moved] = ids.splice(index, 1);
    ids.splice(index + by, 0, moved);
    router.put(reorder.url(), { ids }, { preserveScroll: true });
}

function saveAlt(photo: Image): void {
    router.put(
        update.url(photo.id),
        { alt: alts[photo.id].trim() || null },
        { preserveScroll: true },
    );
}
</script>

<template>
    <div class="space-y-4">
        <ul
            v-if="photos.length"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <li
                v-for="(photo, index) in photos"
                :key="photo.id"
                class="overflow-hidden rounded-xl border border-border bg-background"
            >
                <div class="relative aspect-[4/3] bg-muted">
                    <img
                        :src="photo.src"
                        :srcset="photo.srcset"
                        sizes="(min-width: 1280px) 20vw, (min-width: 640px) 40vw, 90vw"
                        :alt="photo.alt"
                        class="size-full object-cover"
                        loading="lazy"
                    />
                    <span
                        v-if="index === 0"
                        class="absolute top-2 left-2 rounded-full bg-tyrian-800/90 px-3 py-1 text-sm font-medium text-white"
                        >Main photo</span
                    >
                </div>
                <div class="space-y-3 p-3">
                    <div class="space-y-1.5">
                        <label
                            :for="`alt-${photo.id}`"
                            class="text-sm font-medium"
                            >What the photo shows</label
                        >
                        <div class="flex gap-2">
                            <input
                                :id="`alt-${photo.id}`"
                                v-model="alts[photo.id]"
                                type="text"
                                maxlength="250"
                                :class="fieldClass"
                                placeholder="For example: bright double room with a desk"
                                @keydown.enter.prevent="saveAlt(photo)"
                            />
                            <Button
                                v-if="
                                    (alts[photo.id] ?? '') !== (photo.alt ?? '')
                                "
                                variant="outline"
                                class="min-h-11 shrink-0"
                                @click="saveAlt(photo)"
                            >
                                Save
                            </Button>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex gap-1">
                            <Button
                                variant="ghost"
                                size="sm"
                                class="min-h-10"
                                :disabled="index === 0"
                                :aria-label="`Move photo ${index + 1} earlier`"
                                @click="move(index, -1)"
                            >
                                <ArrowLeft /> Earlier
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                class="min-h-10"
                                :disabled="index === photos.length - 1"
                                :aria-label="`Move photo ${index + 1} later`"
                                @click="move(index, 1)"
                            >
                                Later <ArrowRight />
                            </Button>
                        </span>
                        <ConfirmButton
                            :href="destroy.url(photo.id)"
                            method="delete"
                            title="Remove this photo?"
                            description="It's deleted from the website and from here."
                            confirm-label="Remove"
                            variant="ghost"
                            size="sm"
                            danger
                        >
                            <Trash2 /><span class="sr-only"
                                >Remove photo {{ index + 1 }}</span
                            >
                        </ConfirmButton>
                    </div>
                </div>
            </li>
        </ul>
        <p v-else class="text-muted-foreground">
            No photos of {{ of }} yet. Until there are, the website shows a
            drawing.
        </p>

        <div>
            <label
                class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-dashed border-tyrian-400 px-4 py-2 font-medium text-primary focus-within:ring-[3px] focus-within:ring-ring/40 hover:bg-tyrian-50 dark:hover:bg-tyrian-950"
                :class="uploading ? 'pointer-events-none opacity-60' : ''"
            >
                <input
                    ref="input"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    class="sr-only"
                    :disabled="uploading"
                    @change="upload"
                />
                <ImagePlus class="size-5" aria-hidden="true" />
                {{
                    uploading
                        ? progress
                            ? `Uploading, ${Math.round(progress)}%`
                            : 'Uploading'
                        : `Add photos of ${of}`
                }}
            </label>
            <p class="mt-2 text-sm text-muted-foreground">
                JPEG, PNG or WebP, up to 20 at a time. Landscape photos look
                best.
            </p>
            <p
                v-if="error"
                class="mt-2 text-sm font-medium text-destructive"
                role="alert"
            >
                {{ error }}
            </p>
        </div>
    </div>
</template>
