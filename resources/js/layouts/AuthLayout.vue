<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import BrandMark from '@/components/brand/BrandMark.vue';
import BrandName from '@/components/brand/BrandName.vue';
import ReadingPanel from '@/components/ReadingPanel.vue';
import { Toaster } from '@/components/ui/sonner';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();
const page = usePage();
const brand = computed(() => page.props.site?.brand ?? page.props.name);
</script>

<template>
    <div class="grid min-h-svh lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
        <aside
            class="dye-band hidden flex-col justify-between p-12 lg:flex"
            aria-hidden="true"
        >
            <span class="font-display text-3xl font-semibold">{{ brand }}</span>
            <div class="space-y-6">
                <BrandMark class="size-28 text-gold-400" />
                <p
                    class="max-w-sm font-display text-[2.6rem] leading-[1.08] font-medium text-white"
                >
                    Every home, tenant and repair in one calm place.
                </p>
            </div>
            <p class="text-sm text-tyrian-200">
                For the family and the people who help run the homes.
            </p>
        </aside>

        <div class="flex flex-col">
            <div class="flex items-center justify-between p-4 sm:p-6">
                <BrandName small class="lg:invisible" />
                <ReadingPanel />
            </div>
            <main
                id="main"
                class="flex flex-1 items-start justify-center px-5 pt-6 pb-16 sm:items-center sm:pt-0"
            >
                <div class="w-full max-w-md">
                    <div class="mb-8 space-y-2">
                        <h1
                            class="font-display text-4xl leading-tight font-semibold text-tyrian-800 dark:text-white"
                        >
                            {{ title }}
                        </h1>
                        <p v-if="description" class="text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                    <slot />
                </div>
            </main>
        </div>
        <Toaster position="top-center" rich-colors close-button />
    </div>
</template>
