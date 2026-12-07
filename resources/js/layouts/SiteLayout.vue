<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import CookieBanner from '@/components/site/CookieBanner.vue';
import SiteFooter from '@/components/site/SiteFooter.vue';
import SiteHeader from '@/components/site/SiteHeader.vue';
import { Toaster } from '@/components/ui/sonner';

/* Tell screen reader users when a new page has loaded. */
const announcement = ref('');
const stop = router.on('navigate', () => {
    window.setTimeout(() => (announcement.value = document.title), 120);
});
onBeforeUnmount(stop);
</script>

<template>
    <div class="flex min-h-svh flex-col">
        <a href="#main" class="skip-link">Skip to main content</a>
        <CookieBanner />
        <SiteHeader />
        <main id="main" tabindex="-1" class="flex-1 focus:outline-none">
            <slot />
        </main>
        <SiteFooter />
        <p class="sr-only" aria-live="polite">{{ announcement }}</p>
        <Toaster position="top-center" rich-colors close-button />
    </div>
</template>
