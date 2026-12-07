<script setup lang="ts">
/* The layout for the plain-English pages: privacy, cookies, accessibility and so on. */
import { Head } from '@inertiajs/vue3';
import ReadAloudButton from '@/components/ReadAloudButton.vue';

withDefaults(
    defineProps<{
        title: string;
        intro?: string | null;
        updated?: string | null;
        readText?: string | null;
    }>(),
    { intro: null, updated: null, readText: null },
);
</script>

<template>
    <Head :title="title" />
    <div class="mx-auto max-w-3xl px-4 pt-12 sm:px-6 lg:pt-16">
        <h1
            class="font-display text-[2.75rem] leading-tight font-semibold text-tyrian-800 sm:text-[3.5rem] dark:text-white"
        >
            {{ title }}
        </h1>
        <p
            v-if="intro"
            class="mt-4 text-xl leading-relaxed text-muted-foreground"
        >
            {{ intro }}
        </p>
        <div class="mt-5 flex flex-wrap items-center gap-4">
            <ReadAloudButton
                v-if="readText"
                :text="readText"
                label="Read this page aloud"
            />
            <p v-if="updated" class="text-sm text-muted-foreground">
                Last updated {{ updated }}
            </p>
        </div>
        <div
            class="mt-10 space-y-12 text-[1.05rem] leading-relaxed [&_a]:font-medium [&_a]:text-tyrian-600 [&_a]:underline [&_a]:underline-offset-4 dark:[&_a]:text-tyrian-300 [&_h2]:font-display [&_h2]:text-[1.9rem] [&_h2]:leading-tight [&_h2]:font-semibold [&_h2]:text-tyrian-800 dark:[&_h2]:text-white [&_h3]:text-lg [&_h3]:font-semibold [&_li]:mt-1.5 [&_p+p]:mt-4 [&_section>*+*]:mt-4 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:marker:text-gold-500"
        >
            <slot />
        </div>
    </div>
</template>
