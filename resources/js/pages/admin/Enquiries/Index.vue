<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Inbox } from '@lucide/vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import FilterTabs from '@/components/admin/FilterTabs.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { useFilters } from '@/composables/useFilters';
import { relative } from '@/lib/format';
import { toneFor } from '@/lib/ui';
import { withQuery } from '@/lib/url';
import { index } from '@/routes/admin/enquiries';
import type { Option, Paginated } from '@/types';

type EnquiryRow = {
    id: number;
    type: string;
    typeLabel: string;
    name: string;
    email: string | null;
    phone: string | null;
    status: string;
    statusLabel: string;
    property: string | null;
    room: string | null;
    short: string;
    createdAt: string;
    url: string;
};

const props = defineProps<{
    enquiries: Paginated<EnquiryRow>;
    filters: { status: string; type: string | null };
    options: { statuses: Option[]; types: Option[] };
}>();

const filters = useFilters(
    () => withQuery(index.url(), { status: props.filters.status }),
    { type: props.filters.type },
);
</script>

<template>
    <PageHeader
        title="Enquiries"
        description="People asking about your homes through the website. Each enquiry is deleted 12&nbsp;months after it arrives, unless the person became a tenant."
    />

    <div class="space-y-5">
        <FilterTabs
            :options="[
                { value: 'open', label: 'To deal with' },
                { value: 'new', label: 'New' },
                { value: 'closed', label: 'Closed' },
                { value: 'spam', label: 'Spam' },
                { value: 'all', label: 'All' },
            ]"
            :current="props.filters.status"
            param="status"
            label="Which enquiries"
            :query="{ type: filters.type }"
        />
        <div class="max-w-xs">
            <FormSelect
                v-model="filters.type"
                label="What about"
                :options="options.types"
                placeholder="Anything"
            />
        </div>

        <ul v-if="enquiries.data.length" class="space-y-3">
            <li v-for="e in enquiries.data" :key="e.id">
                <Link
                    :href="e.url"
                    class="group block rounded-xl border bg-card p-5 transition-colors hover:border-tyrian-400"
                    :class="
                        e.status === 'new'
                            ? 'border-l-4 border-y-border border-r-border border-l-tyrian-600'
                            : 'border-border'
                    "
                >
                    <span
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <span
                            class="text-lg font-semibold group-hover:underline group-hover:underline-offset-4"
                            >{{ e.name }}</span
                        >
                        <span class="text-sm text-muted-foreground">{{
                            relative(e.createdAt)
                        }}</span>
                    </span>
                    <span class="mt-1 block text-muted-foreground">
                        {{ e.typeLabel
                        }}<template v-if="e.property"
                            >:
                            {{
                                e.room
                                    ? `${e.room} at ${e.property}`
                                    : e.property
                            }}</template
                        >
                    </span>
                    <span class="mt-2 block">{{ e.short }}</span>
                    <span class="mt-3 flex"
                        ><StatusBadge
                            :label="e.statusLabel"
                            :tone="toneFor(e.status)"
                    /></span>
                </Link>
            </li>
        </ul>
        <EmptyState
            v-else
            :icon="Inbox"
            title="No enquiries here"
            description="When someone asks about a home on the website, it appears here and you get a message."
        />

        <Pagination
            :links="enquiries.links"
            :from="enquiries.from"
            :to="enquiries.to"
            :total="enquiries.total"
        />
    </div>
</template>
