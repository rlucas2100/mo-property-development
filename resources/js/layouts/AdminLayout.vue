<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import AdminSidebar from '@/components/admin/AdminSidebar.vue';
import AdminTopBar from '@/components/admin/AdminTopBar.vue';
import { SidebarInset, SidebarProvider } from '@/components/ui/sidebar';
import { Toaster } from '@/components/ui/sonner';

const page = usePage();
const announcement = ref('');
const stop = router.on('navigate', () => {
    window.setTimeout(() => (announcement.value = document.title), 120);
});
onBeforeUnmount(stop);
</script>

<template>
    <SidebarProvider :default-open="page.props.sidebarOpen">
        <a href="#main" class="skip-link">Skip to main content</a>
        <AdminSidebar />
        <SidebarInset class="min-w-0">
            <AdminTopBar />
            <main
                id="main"
                tabindex="-1"
                class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 focus:outline-none sm:px-6 lg:px-8 lg:py-8"
            >
                <slot />
            </main>
        </SidebarInset>
        <p class="sr-only" aria-live="polite">{{ announcement }}</p>
        <Toaster position="top-center" rich-colors close-button />
    </SidebarProvider>
</template>
