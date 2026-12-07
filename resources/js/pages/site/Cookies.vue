<script setup lang="ts">
import { computed } from 'vue';
import ContentPage from '@/components/site/ContentPage.vue';
import { Button } from '@/components/ui/button';
import { useConsent } from '@/composables/useConsent';

type Cookie = { name: string; purpose: string; lasts: string };

const props = defineProps<{
    essential: Cookie[];
    statistics: Cookie[];
    storage: string;
    enabled: boolean;
    consent: boolean | null;
    retention: { rawDays: number; summaryMonths: number };
    geoip: string;
    updated: string;
}>();

const { choice, saving, save } = useConsent();
const current = computed(() => choice.value ?? props.consent);
const status = computed(() =>
    current.value === null
        ? "You haven't chosen yet, so statistics are off."
        : current.value
          ? 'Statistics are on. Thank you.'
          : 'Statistics are off.',
);
</script>

<template>
    <ContentPage
        title="Cookies"
        intro="This site uses as few cookies as possible. Here is what each one does, and how to change your choice."
        :updated="updated"
    >
        <section
            v-if="enabled"
            aria-labelledby="choice"
            class="rounded-2xl border border-border bg-card p-6"
        >
            <h2 id="choice">Your choice</h2>
            <p class="text-lg font-medium" role="status">{{ status }}</p>
            <p>
                Statistics help us see which homes people look at and how they
                find us. They never show who you are.
            </p>
            <div class="flex flex-wrap gap-2">
                <Button
                    class="min-h-11 px-5"
                    :disabled="saving || current === true"
                    @click="save(true, 'custom')"
                    >Allow statistics</Button
                >
                <Button
                    class="min-h-11 px-5"
                    :disabled="saving || current === false"
                    @click="
                        save(false, current ? 'withdraw' : 'reject_optional')
                    "
                    >Turn statistics off</Button
                >
            </div>
            <p class="text-sm text-muted-foreground">
                Turning statistics off also deletes the visits already recorded
                from this browser.
            </p>
        </section>

        <section aria-labelledby="essential">
            <h2 id="essential">Cookies we always use</h2>
            <p>
                These keep the site working and secure, so they can't be turned
                off.
            </p>
            <dl class="divide-y divide-border border-y border-border">
                <div
                    v-for="cookie in essential"
                    :key="cookie.name"
                    class="grid gap-1 py-4 sm:grid-cols-[12rem_1fr]"
                >
                    <dt class="font-mono text-sm font-medium break-all">
                        {{ cookie.name }}
                    </dt>
                    <dd>
                        {{ cookie.purpose }}
                        <span class="block text-sm text-muted-foreground"
                            >Lasts: {{ cookie.lasts }}</span
                        >
                    </dd>
                </div>
            </dl>
        </section>

        <section v-if="enabled" aria-labelledby="optional">
            <h2 id="optional">Statistics cookies (only if you say yes)</h2>
            <dl class="divide-y divide-border border-y border-border">
                <div
                    v-for="cookie in statistics"
                    :key="cookie.name"
                    class="grid gap-1 py-4 sm:grid-cols-[12rem_1fr]"
                >
                    <dt class="font-mono text-sm font-medium break-all">
                        {{ cookie.name }}
                    </dt>
                    <dd>
                        {{ cookie.purpose }}
                        <span class="block text-sm text-muted-foreground"
                            >Lasts: {{ cookie.lasts }}</span
                        >
                    </dd>
                </div>
            </dl>
            <p>{{ geoip }}</p>
            <p>
                Visit details are deleted after {{ retention.rawDays }} days.
                Only totals are kept after that, for
                {{ retention.summaryMonths }}
                months.
            </p>
        </section>

        <section aria-labelledby="storage">
            <h2 id="storage">Settings saved in your browser</h2>
            <p>{{ storage }}</p>
        </section>
    </ContentPage>
</template>
