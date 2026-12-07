<script setup lang="ts">
import { ChevronLeft, ChevronRight, Images } from '@lucide/vue';
import { computed, ref } from 'vue';
import PlaceholderArt from '@/components/site/PlaceholderArt.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { track } from '@/lib/statistics';
import type { ArtKind, Image } from '@/types';

const props = withDefaults(
    defineProps<{ photos: Image[]; name: string; art?: ArtKind | null }>(),
    { art: null },
);

const open = ref(false);
const index = ref(0);
const current = computed(() => props.photos[index.value]);
const preview = computed(() => props.photos.slice(0, 5));
let tracked = false;

function show(i: number): void {
    index.value = i;
    open.value = true;

    if (!tracked) {
        tracked = true;
        track('gallery');
    }
}

function step(by: number): void {
    const count = props.photos.length;
    index.value = (index.value + by + count) % count;
}

function onKey(event: KeyboardEvent): void {
    if (event.key === 'ArrowRight') {
        step(1);
    } else if (event.key === 'ArrowLeft') {
        step(-1);
    }
}
</script>

<template>
    <div>
        <div
            v-if="!photos.length"
            class="relative aspect-[16/9] overflow-hidden rounded-2xl bg-tyrian-900 sm:aspect-[21/9]"
        >
            <PlaceholderArt :kind="art" />
            <p
                class="absolute bottom-3 left-3 rounded-full bg-white/95 px-3 py-1 text-sm font-medium text-ink"
            >
                Photos coming soon
            </p>
        </div>

        <div
            v-else
            class="grid gap-2 overflow-hidden rounded-2xl sm:grid-cols-4 sm:grid-rows-2"
            :class="
                photos.length >= 5 ? 'sm:aspect-[21/9]' : 'sm:aspect-[16/7]'
            "
        >
            <button
                v-for="(photo, i) in preview"
                :key="photo.id"
                type="button"
                class="group relative overflow-hidden bg-muted focus-visible:outline-offset-[-3px]"
                :class="[
                    i === 0
                        ? 'aspect-[4/3] sm:col-span-2 sm:row-span-2 sm:aspect-auto'
                        : 'hidden sm:block',
                    photos.length < 5 && i === 0 ? 'sm:col-span-4' : '',
                ]"
                @click="show(i)"
            >
                <img
                    :src="photo.src"
                    :srcset="photo.srcset"
                    :sizes="i === 0 ? '(min-width: 640px) 50vw, 100vw' : '25vw'"
                    :alt="photo.alt"
                    :loading="i === 0 ? 'eager' : 'lazy'"
                    class="size-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
                    :style="
                        photo.colour
                            ? { backgroundColor: photo.colour }
                            : undefined
                    "
                />
                <span class="sr-only"
                    >Open photo {{ i + 1 }} of {{ photos.length }}</span
                >
            </button>
        </div>
        <Button
            v-if="photos.length > 1"
            variant="outline"
            class="mt-3 min-h-11"
            @click="show(0)"
        >
            <Images /> See all {{ photos.length }} photos
        </Button>

        <Dialog v-model:open="open">
            <DialogContent
                class="max-w-[min(96vw,80rem)] gap-3 border-0 bg-tyrian-950 p-3 text-white sm:p-5"
                @keydown="onKey"
            >
                <DialogTitle class="sr-only">Photos of {{ name }}</DialogTitle>
                <DialogDescription class="sr-only"
                    >Use the left and right arrow keys to move between
                    photos.</DialogDescription
                >
                <figure v-if="current" class="space-y-3">
                    <div
                        class="flex max-h-[75vh] items-center justify-center overflow-hidden rounded-lg bg-black/30"
                    >
                        <img
                            :src="current.src"
                            :srcset="current.srcset"
                            sizes="90vw"
                            :alt="current.alt"
                            class="max-h-[75vh] w-auto object-contain"
                        />
                    </div>
                    <figcaption
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <span class="text-tyrian-100">{{
                            current.caption ?? current.alt
                        }}</span>
                        <span class="flex items-center gap-2">
                            <span
                                class="tabular text-sm text-tyrian-200"
                                aria-live="polite"
                                >{{ index + 1 }} of {{ photos.length }}</span
                            >
                            <Button
                                variant="secondary"
                                size="icon"
                                class="size-11"
                                aria-label="Previous photo"
                                @click="step(-1)"
                                ><ChevronLeft
                            /></Button>
                            <Button
                                variant="secondary"
                                size="icon"
                                class="size-11"
                                aria-label="Next photo"
                                @click="step(1)"
                                ><ChevronRight
                            /></Button>
                        </span>
                    </figcaption>
                </figure>
            </DialogContent>
        </Dialog>
    </div>
</template>
