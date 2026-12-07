<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import Heading from '@/components/Heading.vue';
</script>

<template>
    <Head title="Light or dark" />

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Light or dark"
            description="Choose light or dark colours, or follow your device. For text size, font and spacing, use the Aa button at the top of any page."
        />
        <AppearanceTabs />
    </div>
</template>
