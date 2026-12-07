<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { AlertTriangle, Inbox, Plus, Sparkles, Wrench } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import FilterTabs from '@/components/admin/FilterTabs.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { count, relative } from '@/lib/format';
import { withQuery } from '@/lib/url';
import { create, index } from '@/routes/admin/messages';
import type { MessageRow, Option, Paginated } from '@/types';
import { HAZARD_LABELS } from '@/types';

const props = defineProps<{
    messages: Paginated<MessageRow>;
    filters: { status: string; topic: string | null; q: string };
    counts: Record<string, number>;
    topics: Option[];
}>();

const filters = useFilters(
    () => withQuery(index.url(), { status: props.filters.status }),
    {
        topic: props.filters.topic,
        q: props.filters.q,
    },
);

const tabs = computed(() => [
    { value: 'new', label: 'To deal with', count: props.counts.new ?? 0 },
    { value: 'done', label: 'Dealt with' },
    { value: 'archived', label: 'Put away' },
    { value: 'all', label: 'All' },
]);

const empty = computed(() =>
    props.filters.q || props.filters.topic
        ? {
              title: 'No messages match',
              description: 'Try other words, or clear the topic.',
          }
        : props.filters.status === 'new'
          ? {
                title: 'Nothing to deal with',
                description:
                    'Messages from tenants’ private links land here. You can also paste in a text, WhatsApp or email.',
            }
          : { title: 'No messages here yet', description: null },
);
</script>

<template>
    <PageHeader
        title="Messages"
        description="Texts, emails and calls from tenants, each with a short version so you can see what they need."
    >
        <template #actions>
            <Button as-child class="min-h-11">
                <Link :href="create.url()"><Plus /> Add a message</Link>
            </Button>
        </template>
    </PageHeader>

    <div class="space-y-5">
        <FilterTabs
            :options="tabs"
            :current="props.filters.status"
            param="status"
            label="Which messages"
            :query="{ topic: filters.topic, q: filters.q }"
        />

        <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_14rem]">
            <FormText
                v-model="filters.q"
                label="Search messages"
                sr-label
                type="search"
                placeholder="Search by name or words in the message"
            />
            <FormSelect
                v-model="filters.topic"
                label="Topic"
                sr-label
                :options="topics"
                placeholder="Any topic"
            />
        </div>

        <ul v-if="messages.data.length" class="space-y-3">
            <li v-for="message in messages.data" :key="message.id">
                <Link
                    :href="message.url"
                    class="group block rounded-xl border bg-card p-5 transition-colors hover:border-tyrian-400"
                    :class="
                        message.urgency === 'high' && message.status === 'new'
                            ? 'border-l-4 border-bad/50 border-l-bad'
                            : 'border-border'
                    "
                >
                    <div
                        class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1"
                    >
                        <p class="font-semibold">
                            {{ message.from }}
                            <span
                                v-if="message.property"
                                class="font-normal text-muted-foreground"
                                >, {{ message.property }}</span
                            >
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ message.channelLabel }},
                            {{ relative(message.receivedAt) }}
                        </p>
                    </div>

                    <p
                        class="mt-2 text-lg leading-relaxed group-hover:underline group-hover:underline-offset-4"
                    >
                        {{ message.short }}
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-2 text-sm">
                        <StatusBadge
                            v-if="message.urgency === 'high'"
                            label="Urgent"
                            tone="bad"
                        />
                        <span
                            v-for="hazard in message.hazards.filter(
                                (h) => h !== 'vulnerable',
                            )"
                            :key="hazard"
                            class="inline-flex items-center gap-1 rounded-full bg-bad-soft px-2.5 py-0.5 font-medium text-bad"
                        >
                            <AlertTriangle
                                class="size-3.5"
                                aria-hidden="true"
                            />
                            {{ HAZARD_LABELS[hazard] ?? hazard }}
                        </span>
                        <StatusBadge
                            v-if="message.topicLabel"
                            :label="message.topicLabel"
                            tone="neutral"
                        />
                        <span
                            v-if="message.issue"
                            class="inline-flex items-center gap-1 text-muted-foreground"
                        >
                            <Wrench class="size-3.5" aria-hidden="true" /> Made
                            into {{ message.issue.reference }}
                        </span>
                        <span
                            class="ml-auto inline-flex items-center gap-1 text-muted-foreground"
                        >
                            <Sparkles
                                v-if="message.source === 'claude'"
                                class="size-3.5"
                                aria-hidden="true"
                            />
                            {{ count(message.words) }} words
                        </span>
                    </div>
                </Link>
            </li>
        </ul>

        <EmptyState
            v-else
            :icon="Inbox"
            :title="empty.title"
            :description="empty.description"
        />

        <Pagination
            :links="messages.links"
            :from="messages.from"
            :to="messages.to"
            :total="messages.total"
        />
    </div>
</template>
