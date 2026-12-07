<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    links: { url: string | null; label: string; active: boolean }[];
    from?: number | null;
    to?: number | null;
    total?: number;
}>();

const items = computed(() =>
    props.links.map((link, index) => ({
        ...link,
        kind:
            index === 0
                ? 'previous'
                : index === props.links.length - 1
                  ? 'next'
                  : 'page',
        text: link.label.replace(/&[a-z]+;/g, '').trim(),
    })),
);
</script>

<template>
    <nav
        v-if="links.length > 3"
        aria-label="Pages"
        class="mt-6 flex flex-wrap items-center justify-between gap-3"
    >
        <p v-if="total" class="text-sm text-muted-foreground">
            Showing {{ from }} to {{ to }} of {{ total }}
        </p>
        <ul class="flex flex-wrap items-center gap-1">
            <li v-for="item in items" :key="`${item.kind}-${item.text}`">
                <Link
                    v-if="item.url"
                    :href="item.url"
                    preserve-scroll
                    class="inline-flex min-h-10 min-w-10 items-center justify-center gap-1 rounded-lg border px-3 text-sm font-medium"
                    :class="
                        item.active
                            ? 'border-tyrian-600 bg-tyrian-600 text-white'
                            : 'border-border bg-card hover:border-tyrian-400'
                    "
                    :aria-current="item.active ? 'page' : undefined"
                >
                    <ChevronLeft
                        v-if="item.kind === 'previous'"
                        class="size-4"
                    />
                    <span v-if="item.kind === 'previous'">Previous</span>
                    <span v-else-if="item.kind === 'next'">Next</span>
                    <span v-else>{{ item.text }}</span>
                    <ChevronRight v-if="item.kind === 'next'" class="size-4" />
                </Link>
                <span
                    v-else-if="item.kind === 'page'"
                    class="inline-flex min-h-10 min-w-8 items-center justify-center text-muted-foreground"
                    >{{ item.text }}</span
                >
            </li>
        </ul>
    </nav>
</template>
