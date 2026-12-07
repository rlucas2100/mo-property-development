<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';

withDefaults(
    defineProps<{
        title: string;
        description?: string | null;
        back?: { href: string; label: string } | null;
        headTitle?: string;
    }>(),
    { description: null, back: null, headTitle: undefined },
);
</script>

<template>
    <Head :title="headTitle ?? title" />
    <div
        class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
    >
        <div class="min-w-0 space-y-1.5">
            <Link
                v-if="back"
                :href="back.href"
                class="-ml-1 inline-flex min-h-9 items-center gap-1 rounded-md px-1 text-sm font-medium text-tyrian-600 hover:underline dark:text-tyrian-300"
            >
                <ChevronLeft class="size-4" aria-hidden="true" />{{
                    back.label
                }}
            </Link>
            <h1
                class="font-display text-[2.1rem] leading-[1.1] font-semibold text-balance text-tyrian-800 sm:text-[2.5rem] dark:text-white"
            >
                {{ title }}
            </h1>
            <p v-if="description" class="max-w-2xl text-muted-foreground">
                {{ description }}
            </p>
            <slot name="meta" />
        </div>
        <div v-if="$slots.actions" class="flex shrink-0 flex-wrap gap-2">
            <slot name="actions" />
        </div>
    </div>
</template>
