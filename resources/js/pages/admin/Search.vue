<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    Contact,
    Home,
    Inbox,
    MessageSquareText,
    Search as SearchIcon,
    User,
    Wrench,
} from '@lucide/vue';
import type { Component } from 'vue';
import { onMounted, ref, watch } from 'vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { fieldClass } from '@/lib/ui';
import { search } from '@/routes/admin';

const props = defineProps<{
    q: string;
    results: {
        label: string;
        items: {
            title: string;
            detail: string | null;
            url: string;
            kind: string;
        }[];
    }[];
}>();

const icons: Record<string, Component> = {
    person: User,
    home: Home,
    repair: Wrench,
    complaint: Wrench,
    contact: Contact,
    message: MessageSquareText,
    enquiry: Inbox,
};

const term = ref(props.q);
const input = ref<HTMLInputElement | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(term, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get(
            search.url({ query: { q: value.trim() || undefined } }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 300);
});

onMounted(() => input.value?.focus());
</script>

<template>
    <PageHeader
        title="Search"
        description="Find a tenant, home, repair, message, contact or enquiry."
    />

    <form role="search" class="max-w-2xl" @submit.prevent>
        <label for="search-box" class="sr-only">Search everything</label>
        <div class="relative">
            <SearchIcon
                class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <input
                id="search-box"
                ref="input"
                v-model="term"
                type="search"
                autocomplete="off"
                placeholder="Type a name, postcode, reference or a few words"
                :class="[fieldClass, 'min-h-12 pl-11 text-lg']"
            />
        </div>
    </form>

    <div class="mt-8 max-w-3xl space-y-8" aria-live="polite">
        <section
            v-for="group in results"
            :key="group.label"
            :aria-labelledby="`results-${group.label}`"
        >
            <h2
                :id="`results-${group.label}`"
                class="mb-3 text-lg font-semibold"
            >
                {{ group.label }}
            </h2>
            <ul
                class="divide-y divide-border rounded-xl border border-border bg-card"
            >
                <li v-for="item in group.items" :key="item.url">
                    <Link
                        :href="item.url"
                        class="group flex items-center gap-3 px-5 py-3.5 hover:bg-muted/50"
                    >
                        <component
                            :is="icons[item.kind] ?? SearchIcon"
                            class="size-5 shrink-0 text-tyrian-600 dark:text-tyrian-300"
                            aria-hidden="true"
                        />
                        <span class="min-w-0">
                            <span
                                class="block font-medium group-hover:underline group-hover:underline-offset-4"
                                >{{ item.title }}</span
                            >
                            <span
                                v-if="item.detail"
                                class="block text-sm text-muted-foreground"
                                >{{ item.detail }}</span
                            >
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <EmptyState
            v-if="q.length >= 2 && !results.length"
            :icon="SearchIcon"
            :title="`Nothing found for “${q}”`"
            description="Try fewer words, part of a name, or a repair reference like R-1024."
        />
        <p v-else-if="q.length < 2" class="text-muted-foreground">
            Type at least two letters.
        </p>
    </div>
</template>
