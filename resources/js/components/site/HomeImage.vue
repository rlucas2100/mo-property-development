<script setup lang="ts">
/* A photo when there is one, otherwise the drawing of that kind of home. */
import PlaceholderArt from '@/components/site/PlaceholderArt.vue';
import type { ArtKind, Image } from '@/types';

withDefaults(
    defineProps<{
        image: Image | null;
        art?: ArtKind | null;
        eager?: boolean;
        sizes?: string;
    }>(),
    { art: null, eager: false, sizes: undefined },
);
</script>

<template>
    <img
        v-if="image"
        :src="image.src"
        :srcset="image.srcset"
        :sizes="sizes ?? image.sizes"
        :width="image.width ?? undefined"
        :height="image.height ?? undefined"
        :alt="image.alt"
        :loading="eager ? 'eager' : 'lazy'"
        :fetchpriority="eager ? 'high' : undefined"
        decoding="async"
        class="size-full object-cover"
        :style="image.colour ? { backgroundColor: image.colour } : undefined"
    />
    <PlaceholderArt v-else :kind="art" />
</template>
