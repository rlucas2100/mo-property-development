<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import BrandMark from '@/components/brand/BrandMark.vue';

const props = withDefaults(
    defineProps<{ href?: string; inverse?: boolean; small?: boolean }>(),
    { href: undefined, inverse: false, small: false },
);
const page = usePage();
const brand = computed(() => page.props.site?.brand ?? page.props.name);
const target = computed(() => props.href ?? page.props.site?.home ?? '/');
</script>

<template>
    <Link
        :href="target"
        class="group inline-flex items-center gap-3 rounded-lg"
        :class="inverse ? 'text-white' : 'text-tyrian-800 dark:text-white'"
    >
        <BrandMark tile :class="small ? 'size-8' : 'size-10'" />
        <span
            class="font-display leading-none font-semibold tracking-tight"
            :class="small ? 'text-xl' : 'text-2xl'"
            >{{ brand }}</span
        >
    </Link>
</template>
