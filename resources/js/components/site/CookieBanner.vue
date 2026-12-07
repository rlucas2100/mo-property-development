<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Cookie } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useConsent } from '@/composables/useConsent';

const { analytics, choice, showBanner, saving, save } = useConsent();
const managing = ref(false);
const statistics = ref(false);

watch(managing, (open) => {
    if (open) {
        statistics.value = choice.value ?? false;
    }
});

async function saveCustom(): Promise<void> {
    if (await save(statistics.value, 'custom')) {
        managing.value = false;
    }
}
</script>

<template>
    <section
        v-if="showBanner"
        aria-labelledby="cookie-banner-title"
        class="fixed inset-x-0 bottom-0 z-50 p-3 sm:p-4 print:hidden"
    >
        <div
            class="mx-auto max-w-3xl rounded-2xl border border-gold-400/50 bg-card p-5 text-card-foreground shadow-[0_18px_50px_-12px_rgb(42_14_58/0.45)] sm:p-6"
        >
            <div class="flex gap-4">
                <Cookie
                    class="mt-1 hidden size-6 shrink-0 text-gold-600 sm:block"
                    aria-hidden="true"
                />
                <div class="space-y-3">
                    <h2
                        id="cookie-banner-title"
                        class="font-display text-2xl leading-tight font-semibold text-tyrian-800 dark:text-white"
                    >
                        Can we count your visit?
                    </h2>
                    <p class="max-w-prose text-[0.95rem]">
                        We'd like to use two small cookies to count visits and
                        see which homes people look at. No adverts, and nothing
                        is shared or sold. If you say no, the site works just
                        the same.
                        <Link
                            :href="analytics?.cookiesUrl ?? '#'"
                            class="font-medium text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                            >About our cookies</Link
                        >
                    </p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <Button
                            class="min-h-11 px-5"
                            :disabled="saving"
                            @click="save(true, 'accept_all')"
                            >Accept all</Button
                        >
                        <Button
                            class="min-h-11 px-5"
                            :disabled="saving"
                            @click="save(false, 'reject_optional')"
                            >Reject optional</Button
                        >
                        <Button
                            variant="outline"
                            class="min-h-11 px-5"
                            :disabled="saving"
                            @click="managing = true"
                            >Manage preferences</Button
                        >
                    </div>
                </div>
            </div>
        </div>
    </section>

    <Dialog v-model:open="managing">
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="font-display text-2xl"
                    >Cookie preferences</DialogTitle
                >
                <DialogDescription>
                    Choose which cookies we can use. You can change this at any
                    time from the Cookies link at the bottom of every page.
                </DialogDescription>
            </DialogHeader>
            <div class="space-y-3">
                <div class="rounded-xl border border-border p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 class="font-semibold">Essential</h3>
                            <p class="text-sm text-muted-foreground">
                                Keep forms working and the site secure. These
                                can't be turned off.
                            </p>
                        </div>
                        <span
                            class="shrink-0 rounded-full bg-muted px-3 py-1 text-sm font-medium"
                            >Always on</span
                        >
                    </div>
                </div>
                <label
                    class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-border p-4 has-[:checked]:border-tyrian-600"
                >
                    <span>
                        <span class="block font-semibold"
                            >Visitor statistics</span
                        >
                        <span class="block text-sm text-muted-foreground">
                            Counts visits and which homes are viewed. Your town
                            is worked out roughly; your internet address is
                            never saved.
                        </span>
                    </span>
                    <input
                        v-model="statistics"
                        type="checkbox"
                        role="switch"
                        class="peer mt-1 size-6 shrink-0 accent-tyrian-600"
                    />
                </label>
            </div>
            <DialogFooter class="gap-2">
                <Button class="min-h-11" :disabled="saving" @click="saveCustom"
                    >Save my choice</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
