<script setup lang="ts">
/* Open the location in a maps app, or copy the coordinates for a satnav. */
import { Check, Copy } from '@lucide/vue';
import { ref } from 'vue';
import type { MapLinks } from '@/types';

const props = defineProps<{ links: MapLinks; label: string }>();
const copied = ref(false);

async function copy(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.links.coords);
        copied.value = true;
        window.setTimeout(() => (copied.value = false), 2500);
    } catch {
        copied.value = false;
    }
}
</script>

<template>
    <div class="space-y-4">
        <ul class="flex flex-wrap gap-2">
            <li>
                <a
                    :href="links.google"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex min-h-11 items-center rounded-lg border border-border bg-card px-4 font-medium hover:border-tyrian-400"
                    >Google Maps<span class="sr-only">
                        (opens in a new tab)</span
                    ></a
                >
            </li>
            <li>
                <a
                    :href="links.apple"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex min-h-11 items-center rounded-lg border border-border bg-card px-4 font-medium hover:border-tyrian-400"
                    >Apple Maps<span class="sr-only">
                        (opens in a new tab)</span
                    ></a
                >
            </li>
            <li>
                <a
                    :href="links.osm"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex min-h-11 items-center rounded-lg border border-border bg-card px-4 font-medium hover:border-tyrian-400"
                    >OpenStreetMap<span class="sr-only">
                        (opens in a new tab)</span
                    ></a
                >
            </li>
            <li>
                <a
                    :href="links.directions"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex min-h-11 items-center rounded-lg bg-tyrian-600 px-4 font-medium text-white hover:bg-tyrian-700"
                    >Get directions<span class="sr-only">
                        to {{ label }} (opens Google Maps)</span
                    ></a
                >
            </li>
        </ul>
        <dl class="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-[auto_1fr]">
            <dt class="text-muted-foreground">Latitude, longitude</dt>
            <dd class="flex items-center gap-2">
                <span class="tabular">{{ links.coords }}</span>
                <button
                    type="button"
                    class="inline-flex min-h-8 items-center gap-1 rounded-md px-2 font-medium text-tyrian-600 hover:bg-accent dark:text-tyrian-300"
                    @click="copy"
                >
                    <Check v-if="copied" class="size-4" aria-hidden="true" />
                    <Copy v-else class="size-4" aria-hidden="true" />
                    {{ copied ? 'Copied' : 'Copy' }}
                </button>
            </dd>
            <dt class="text-muted-foreground">For a satnav</dt>
            <dd class="tabular">{{ links.dms }}</dd>
        </dl>
        <p class="text-sm text-muted-foreground">
            The pin shows the street, not the exact front door. We share the
            full address when you book a viewing.
        </p>
    </div>
</template>
