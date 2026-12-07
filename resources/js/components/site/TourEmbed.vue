<script setup lang="ts">
/* A virtual tour or video that only loads (and only contacts the tour site) when asked. */
import { Play, Rotate3d } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { track } from '@/lib/statistics';

const props = defineProps<{
    src: string;
    title: string;
    kind: 'tour' | 'video';
}>();
const loaded = ref(false);

function load(): void {
    loaded.value = true;
    track('tour');
}
</script>

<template>
    <div
        class="relative aspect-video overflow-hidden rounded-2xl border border-border bg-tyrian-950"
    >
        <iframe
            v-if="loaded"
            :src="props.src"
            :title="title"
            class="size-full"
            allow="fullscreen; xr-spatial-tracking; accelerometer; gyroscope"
            allowfullscreen
            loading="lazy"
            referrerpolicy="strict-origin-when-cross-origin"
        />
        <div
            v-else
            class="dye-band flex size-full flex-col items-center justify-center gap-4 p-6 text-center"
        >
            <component
                :is="kind === 'tour' ? Rotate3d : Play"
                class="size-10 text-gold-400"
                aria-hidden="true"
            />
            <p class="max-w-sm text-tyrian-100">
                {{
                    kind === 'tour'
                        ? 'Walk round the home from your sofa.'
                        : 'A short film of the home.'
                }}
                It opens from another website.
            </p>
            <Button variant="secondary" class="min-h-11 px-5" @click="load">
                {{
                    kind === 'tour' ? 'Open the virtual tour' : 'Play the video'
                }}
            </Button>
        </div>
    </div>
</template>
