<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CircleCheck } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { telUrl } from '@/lib/contact';
import { home } from '@/routes';
import { index as homesIndex } from '@/routes/properties';

const props = defineProps<{
    type: 'rent' | 'viewing' | 'short_stay' | 'general' | 'landlord';
}>();
const page = usePage();
const phone = computed(() => page.props.site?.phone);
const phoneUrl = computed(() => telUrl(phone.value));
const next = computed(
    () =>
        ({
            rent: 'We will reply within a day with answers and, if the room is still free, some times to come and see it.',
            viewing:
                'We will reply within a day to confirm a time for your viewing, with the full address.',
            short_stay:
                'We will check the dates and reply within a day to confirm your stay and how to pay.',
            general: 'We will reply within a day.',
            landlord:
                'We will reply within two working days to talk about your home and how we could help.',
        })[props.type],
);
</script>

<template>
    <Head title="Thank you" />
    <div class="mx-auto max-w-2xl px-4 pt-16 pb-8 sm:px-6 lg:pt-24">
        <CircleCheck class="size-12 text-good" aria-hidden="true" />
        <h1
            class="mt-4 font-display text-[3rem] leading-tight font-semibold text-tyrian-800 dark:text-white"
        >
            Thank you, we've got your message
        </h1>
        <p class="mt-4 text-xl leading-relaxed">{{ next }}</p>
        <p class="mt-3 text-muted-foreground">
            Our reply will come from the email address on this website, so it's
            worth checking your junk folder too.
        </p>
        <p v-if="phoneUrl" class="mt-3 text-muted-foreground">
            In a hurry? Call us on
            <a
                :href="phoneUrl"
                class="font-medium text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                >{{ phone }}</a
            >.
        </p>
        <div class="mt-10 flex flex-wrap gap-3">
            <Button
                v-if="type !== 'landlord'"
                as-child
                class="min-h-12 px-6 text-base"
            >
                <Link :href="homesIndex.url()">Look at more homes</Link>
            </Button>
            <Button
                as-child
                :variant="type === 'landlord' ? 'default' : 'outline'"
                class="min-h-12 px-6 text-base"
            >
                <Link :href="home.url()">Back to the start</Link>
            </Button>
        </div>
    </div>
</template>
