<script setup lang="ts">
/* The contents of a guide: the landlord guide or the agent guide. */
import { Link } from '@inertiajs/vue3';
import GuideIcon from '@/components/admin/GuideIcon.vue';
import PageHeader from '@/components/admin/PageHeader.vue';

defineProps<{
    book: { title: string; description: string; note: string };
    topics: {
        key: string;
        title: string;
        icon: string;
        short: string;
        url: string;
    }[];
}>();
</script>

<template>
    <PageHeader :title="book.title" :description="book.description" />

    <ul class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <li v-for="topic in topics" :key="topic.key">
            <Link
                :href="topic.url"
                class="group flex h-full gap-4 rounded-xl border border-border bg-card p-5 transition-colors hover:border-tyrian-400"
            >
                <span
                    class="flex size-11 shrink-0 items-center justify-center rounded-full bg-tyrian-100 text-tyrian-800 dark:bg-tyrian-900 dark:text-tyrian-100"
                >
                    <GuideIcon :name="topic.icon" class="size-5" />
                </span>
                <span class="min-w-0">
                    <span
                        class="block text-lg font-semibold group-hover:underline group-hover:underline-offset-4"
                        >{{ topic.title }}</span
                    >
                    <span class="mt-1 block text-muted-foreground">{{
                        topic.short
                    }}</span>
                </span>
            </Link>
        </li>
    </ul>

    <p class="mt-8 max-w-3xl text-sm text-muted-foreground">
        {{ book.note }}
    </p>
</template>
