<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CalendarClock,
    Clock,
    MessageSquareWarning,
    Plus,
    Wrench,
} from '@lucide/vue';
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
import { date, plural, relative } from '@/lib/format';
import { toneFor } from '@/lib/ui';
import { withQuery } from '@/lib/url';
import { create, index } from '@/routes/admin/issues';
import type { HomeOption, IssueRow, Option, Paginated } from '@/types';

const props = defineProps<{
    issues: Paginated<IssueRow>;
    filters: {
        kind: string | null;
        status: string;
        priority: string | null;
        property: number | null;
        q: string;
    };
    homes: HomeOption[];
    counts: { open: number; emergency: number; overdue: number };
    priorities: Option[];
}>();

const filters = useFilters(
    () => withQuery(index.url(), { status: props.filters.status }),
    {
        kind: props.filters.kind,
        priority: props.filters.priority,
        property: props.filters.property,
        q: props.filters.q,
    },
);

const tabs = computed(() => [
    { value: 'open', label: 'Open', count: props.counts.open },
    { value: 'closed', label: 'Fixed and closed' },
    { value: 'all', label: 'All' },
]);

const edge: Record<string, string> = {
    emergency: 'border-l-bad',
    urgent: 'border-l-warn',
    routine: 'border-l-tyrian-300 dark:border-l-tyrian-600',
    low: 'border-l-border',
};
</script>

<template>
    <PageHeader
        title="Repairs and complaints"
        description="Everything tenants have reported, with the most urgent first."
    >
        <template #actions>
            <Button as-child class="min-h-11">
                <Link :href="create.url({ query: { kind: 'repair' } })"
                    ><Plus /> Add a repair</Link
                >
            </Button>
            <Button as-child variant="outline" class="min-h-11">
                <Link :href="create.url({ query: { kind: 'complaint' } })"
                    ><MessageSquareWarning /> Log a complaint</Link
                >
            </Button>
        </template>
    </PageHeader>

    <div class="space-y-5">
        <p
            v-if="counts.emergency || counts.overdue"
            class="flex flex-wrap gap-2"
            role="status"
        >
            <span
                v-if="counts.emergency"
                class="inline-flex items-center gap-1.5 rounded-full bg-bad-soft px-3 py-1 font-medium text-bad"
            >
                <AlertTriangle class="size-4" aria-hidden="true" />
                {{ plural(counts.emergency, 'emergency', 'emergencies') }} open
            </span>
            <span
                v-if="counts.overdue"
                class="inline-flex items-center gap-1.5 rounded-full bg-warn-soft px-3 py-1 font-medium text-warn"
            >
                <Clock class="size-4" aria-hidden="true" />
                {{ plural(counts.overdue, 'first reply', 'first replies') }}
                overdue
            </span>
        </p>

        <FilterTabs
            :options="tabs"
            :current="props.filters.status"
            param="status"
            label="Which repairs"
            :query="{
                kind: filters.kind,
                priority: filters.priority,
                property: filters.property,
                q: filters.q,
            }"
        />

        <div
            class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_11rem_11rem_13rem]"
        >
            <FormText
                v-model="filters.q"
                label="Search"
                sr-label
                type="search"
                placeholder="Search by title or reference"
                class="sm:col-span-2 xl:col-span-1"
            />
            <FormSelect
                v-model="filters.kind"
                label="Repairs or complaints"
                sr-label
                :options="[
                    { value: 'repair', label: 'Repairs' },
                    { value: 'complaint', label: 'Complaints' },
                ]"
                placeholder="Repairs and complaints"
            />
            <FormSelect
                v-model="filters.priority"
                label="How urgent"
                sr-label
                :options="priorities"
                placeholder="Any urgency"
            />
            <FormSelect
                v-model="filters.property"
                label="Home"
                sr-label
                :options="homes.map((h) => ({ value: h.id, label: h.name }))"
                placeholder="All homes"
            />
        </div>

        <ul v-if="issues.data.length" class="space-y-3">
            <li v-for="issue in issues.data" :key="issue.id">
                <Link
                    :href="issue.url"
                    class="group block rounded-xl border border-l-4 border-border bg-card p-5 transition-colors hover:border-tyrian-400"
                    :class="
                        issue.open ? edge[issue.priority] : 'border-l-border'
                    "
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2"
                    >
                        <div class="min-w-0">
                            <p class="text-sm text-muted-foreground">
                                {{ issue.reference }}, {{ issue.categoryLabel
                                }}<template v-if="issue.property"
                                    >, {{ issue.property }}</template
                                ><template v-if="issue.room">
                                    ({{ issue.room }})</template
                                >
                            </p>
                            <p
                                class="mt-1 text-lg font-semibold group-hover:underline group-hover:underline-offset-4"
                            >
                                <AlertTriangle
                                    v-if="issue.hazard"
                                    class="mr-1 inline size-5 -translate-y-0.5 text-bad"
                                    aria-label="Safety risk"
                                />
                                {{ issue.title }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <StatusBadge
                                v-if="
                                    issue.open && issue.priority !== 'routine'
                                "
                                :label="issue.priorityLabel"
                                :status="issue.priority"
                            />
                            <StatusBadge
                                :label="issue.statusLabel"
                                :tone="toneFor(issue.status)"
                            />
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm">
                        <span
                            v-if="issue.open && issue.overdue"
                            class="inline-flex items-center gap-1.5 font-medium text-bad"
                        >
                            <Clock class="size-4" aria-hidden="true" /> First
                            reply overdue
                        </span>
                        <span
                            v-else-if="
                                issue.status === 'new' && issue.respondBy
                            "
                            class="inline-flex items-center gap-1.5 text-muted-foreground"
                        >
                            <Clock class="size-4" aria-hidden="true" /> Reply by
                            {{ date(issue.respondBy, 'dateTime') }}
                        </span>
                        <span
                            v-if="issue.scheduledFor && issue.open"
                            class="inline-flex items-center gap-1.5 text-muted-foreground"
                        >
                            <CalendarClock class="size-4" aria-hidden="true" />
                            Booked in for
                            {{ date(issue.scheduledFor, 'dateTime')
                            }}<template v-if="issue.contactName"
                                >, {{ issue.contactName }}</template
                            >
                        </span>
                        <span class="text-muted-foreground"
                            >Reported {{ relative(issue.reportedAt) }}</span
                        >
                    </div>
                </Link>
            </li>
        </ul>

        <EmptyState
            v-else
            :icon="Wrench"
            :title="
                props.filters.status === 'open' && !props.filters.q
                    ? 'No open repairs or complaints'
                    : 'Nothing matches'
            "
            :description="
                props.filters.status === 'open' && !props.filters.q
                    ? 'Tenants report problems through their private link, and you can add one yourself.'
                    : 'Try other words, or clear the filters.'
            "
        />

        <Pagination
            :links="issues.links"
            :from="issues.from"
            :to="issues.to"
            :total="issues.total"
        />
    </div>
</template>
