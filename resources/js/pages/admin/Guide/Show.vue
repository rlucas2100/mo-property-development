<script setup lang="ts">
/* One topic of a guide: the landlord guide or the agent guide. */
import { Link } from '@inertiajs/vue3';
import { CircleCheck, ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import GuideIcon from '@/components/admin/GuideIcon.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import Prose from '@/components/Prose.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';

const props = defineProps<{
    book: { title: string; url: string };
    topic: {
        key: string;
        title: string;
        icon: string;
        short: string;
        points: string[];
        sections: { heading: string; body: string }[];
        actions: string[];
        links: { label: string; url: string }[];
    };
    related: {
        key: string;
        title: string;
        icon: string;
        short: string;
        url: string;
    }[];
    checked: string;
}>();

/* Everything on the page, for reading aloud. */
const spoken = computed(() =>
    [
        props.topic.title,
        props.topic.short,
        'In short.',
        ...props.topic.points,
        ...props.topic.sections.flatMap((s) => [s.heading, s.body]),
        'What to do.',
        ...props.topic.actions,
    ].join('\n\n'),
);
</script>

<template>
    <PageHeader
        :title="topic.title"
        :description="topic.short"
        :back="{ href: book.url, label: book.title }"
    >
        <template #actions>
            <ReadAloudButton :text="spoken" label="Read this page aloud" />
        </template>
    </PageHeader>

    <div class="grid gap-6 lg:grid-cols-3">
        <article class="min-w-0 space-y-6 lg:col-span-2">
            <Panel title="In short">
                <ul class="space-y-3 text-lg">
                    <li
                        v-for="(point, i) in topic.points"
                        :key="i"
                        class="flex gap-3"
                    >
                        <span
                            class="mt-2.5 size-2 shrink-0 rounded-full bg-gold-500"
                            aria-hidden="true"
                        />
                        <span>{{ point }}</span>
                    </li>
                </ul>
            </Panel>

            <Panel
                v-for="section in topic.sections"
                :key="section.heading"
                :title="section.heading"
            >
                <Prose :text="section.body" size="lg" />
            </Panel>
        </article>

        <aside class="space-y-6">
            <Panel title="What to do">
                <ul class="space-y-3">
                    <li
                        v-for="(action, i) in topic.actions"
                        :key="i"
                        class="flex gap-3"
                    >
                        <CircleCheck
                            class="mt-0.5 size-5 shrink-0 text-tyrian-600 dark:text-tyrian-300"
                            aria-hidden="true"
                        />
                        <span>{{ action }}</span>
                    </li>
                </ul>
            </Panel>

            <Panel title="Official pages">
                <ul class="space-y-3">
                    <li v-for="link in topic.links" :key="link.url">
                        <a
                            :href="link.url"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-start gap-2 text-primary underline underline-offset-4"
                        >
                            <ExternalLink
                                class="mt-1 size-4 shrink-0"
                                aria-hidden="true"
                            />
                            <span
                                >{{ link.label
                                }}<span class="sr-only">
                                    (opens in a new tab)</span
                                ></span
                            >
                        </a>
                    </li>
                </ul>
                <template #footer>
                    <p class="text-sm text-muted-foreground">
                        Checked on {{ checked }}. General information, not legal
                        advice.
                    </p>
                </template>
            </Panel>

            <Panel v-if="related.length" title="Related">
                <ul class="space-y-3">
                    <li v-for="r in related" :key="r.key">
                        <Link
                            :href="r.url"
                            class="group flex items-start gap-3"
                        >
                            <GuideIcon
                                :name="r.icon"
                                class="mt-0.5 size-5 shrink-0 text-tyrian-600 dark:text-tyrian-300"
                            />
                            <span
                                class="font-medium text-primary group-hover:underline group-hover:underline-offset-4"
                                >{{ r.title }}</span
                            >
                        </Link>
                    </li>
                </ul>
            </Panel>
        </aside>
    </div>
</template>
