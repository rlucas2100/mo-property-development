<script setup lang="ts">
import { Camera, X } from '@lucide/vue';
import { onBeforeUnmount, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        label?: string;
        max?: number;
        error?: string | null;
    }>(),
    { label: 'Photos', max: 8, error: null },
);

const files = defineModel<File[]>({ required: true });
const previews = ref<{ name: string; url: string }[]>([]);

function pick(event: Event): void {
    const input = event.target as HTMLInputElement;
    const chosen = Array.from(input.files ?? []).slice(
        0,
        props.max - files.value.length,
    );
    files.value = [...files.value, ...chosen];
    input.value = '';
}

function remove(index: number): void {
    files.value = files.value.filter((_, i) => i !== index);
}

// Keep the little previews in step with the chosen files (and free them afterwards).
watch(
    files,
    (list) => {
        previews.value.forEach((preview) => URL.revokeObjectURL(preview.url));
        previews.value = list.map((file) => ({
            name: file.name,
            url: URL.createObjectURL(file),
        }));
    },
    { immediate: true },
);
onBeforeUnmount(() =>
    previews.value.forEach((preview) => URL.revokeObjectURL(preview.url)),
);
</script>

<template>
    <div class="space-y-2">
        <p class="font-medium">
            {{ label }}
            <span class="font-normal text-muted-foreground"
                >(optional, up to {{ max }})</span
            >
        </p>
        <ul v-if="previews.length" class="flex flex-wrap gap-3">
            <li
                v-for="(preview, index) in previews"
                :key="preview.url"
                class="relative"
            >
                <img
                    :src="preview.url"
                    :alt="`Photo ${index + 1}: ${preview.name}`"
                    class="size-24 rounded-lg object-cover"
                />
                <button
                    type="button"
                    class="absolute -top-2 -right-2 flex size-8 items-center justify-center rounded-full bg-ink text-white"
                    :aria-label="`Remove photo ${index + 1}`"
                    @click="remove(index)"
                >
                    <X class="size-4" />
                </button>
            </li>
        </ul>
        <label
            v-if="files.length < max"
            class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-border bg-background px-4 font-medium hover:border-tyrian-400 has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-ring"
        >
            <Camera class="size-5" aria-hidden="true" />
            Add photos
            <input
                type="file"
                accept="image/jpeg,image/png,image/webp"
                multiple
                class="sr-only"
                @change="pick"
            />
        </label>
        <p v-if="error" class="text-sm font-medium text-destructive">
            {{ error }}
        </p>
    </div>
</template>
