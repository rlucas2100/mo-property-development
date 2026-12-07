<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import AdminUserMenu from '@/components/admin/AdminUserMenu.vue';
import ReadingPanel from '@/components/ReadingPanel.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { search } from '@/routes/admin';

const page = usePage();
const query = ref('');

function currentQuery(): string {
    const url = new URL(page.url, window.location.origin);

    return url.pathname ===
        new URL(search.url(), window.location.origin).pathname
        ? (url.searchParams.get('q') ?? '')
        : '';
}

watch(
    () => page.url,
    () => (query.value = currentQuery()),
    { immediate: true },
);

function submit(): void {
    if (query.value.trim()) {
        router.get(search.url({ query: { q: query.value.trim() } }));
    }
}
</script>

<template>
    <header
        class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-2 border-b border-border bg-background/95 px-3 backdrop-blur sm:px-5 print:hidden"
    >
        <SidebarTrigger class="size-11" aria-label="Show or hide the menu" />
        <form
            role="search"
            class="relative ml-1 max-w-md flex-1"
            @submit.prevent="submit"
        >
            <label for="admin-search" class="sr-only"
                >Search tenants, homes, messages and repairs</label
            >
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4.5 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <input
                id="admin-search"
                v-model="query"
                type="search"
                enterkeyhint="search"
                placeholder="Search names, homes, repairs"
                class="h-11 w-full rounded-full border border-input/60 bg-card pr-4 pl-10 text-[0.95rem] placeholder:text-muted-foreground/80 focus:border-ring"
            />
        </form>
        <div class="ml-auto flex items-center gap-1">
            <ReadingPanel compact />
            <AdminUserMenu />
        </div>
    </header>
</template>
