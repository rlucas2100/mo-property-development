<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import BrandMark from '@/components/brand/BrandMark.vue';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';
import { create as enquire } from '@/routes/enquiries';

const props = defineProps<{ status: number }>();

const text = computed(
    () =>
        ({
            403: {
                title: "This page isn't open to you",
                body: "You don't have permission to see it. If you think you should, ask the owner to check your role.",
            },
            404: {
                title: "We can't find that page",
                body: 'It may have moved, or the link may be wrong. Try the homes page, or send us a message.',
            },
            419: {
                title: 'This page timed out',
                body: 'For your security, forms stop working after a while. Please go back, refresh the page and try again.',
            },
            429: {
                title: 'Too many tries',
                body: 'Please wait a minute, then try again.',
            },
            503: {
                title: 'Back very soon',
                body: "We're making some improvements. Please try again in a few minutes.",
            },
        })[props.status] ?? {
            title: 'Something went wrong on our side',
            body: "Sorry about that. We've been told about it. Please try again in a few minutes.",
        },
);
</script>

<template>
    <Head :title="text.title" />
    <div class="mx-auto max-w-2xl px-4 pt-20 pb-8 sm:px-6">
        <BrandMark class="size-16 text-gold-500" />
        <h1
            class="mt-6 font-display text-[2.75rem] leading-tight font-semibold text-tyrian-800 dark:text-white"
        >
            {{ text.title }}
        </h1>
        <p class="mt-4 text-xl leading-relaxed">{{ text.body }}</p>
        <div class="mt-10 flex flex-wrap gap-3">
            <Button as-child class="min-h-12 px-6 text-base">
                <Link :href="home.url()">Go to the home page</Link>
            </Button>
            <Button
                v-if="status === 404"
                as-child
                variant="outline"
                class="min-h-12 px-6 text-base"
            >
                <Link :href="enquire.url()">Send us a message</Link>
            </Button>
        </div>
        <p class="mt-8 text-sm text-muted-foreground">Error {{ status }}</p>
    </div>
</template>
