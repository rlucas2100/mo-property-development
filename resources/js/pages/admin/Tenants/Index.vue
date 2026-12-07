<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus, Users } from '@lucide/vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import FilterTabs from '@/components/admin/FilterTabs.vue';
import FormText from '@/components/admin/form/FormText.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { useFilters } from '@/composables/useFilters';
import { initials } from '@/lib/format';
import { toneFor } from '@/lib/ui';
import { withQuery } from '@/lib/url';
import { create, index } from '@/routes/admin/tenants';
import type { Paginated } from '@/types';

type TenantRow = {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    place: string | null;
    status: string | null;
    statusLabel: string;
    rent: string | null;
    balance: number;
    balanceLabel: string;
    url: string;
    tenancyUrl: string | null;
};

const props = defineProps<{
    tenants: Paginated<TenantRow>;
    filters: { show: string; q: string };
}>();

const filters = useFilters(
    () => withQuery(index.url(), { show: props.filters.show }),
    { q: props.filters.q },
);
</script>

<template>
    <PageHeader
        title="Tenants"
        description="Everyone who rents from you, with where they live and whether the rent is up to date."
    >
        <template #actions>
            <Button as-child class="min-h-11">
                <Link :href="create.url()"><Plus /> Add a tenant</Link>
            </Button>
        </template>
    </PageHeader>

    <div class="space-y-5">
        <FilterTabs
            :options="[
                { value: 'current', label: 'Living with you' },
                { value: 'past', label: 'Moved out' },
                { value: 'all', label: 'Everyone' },
            ]"
            :current="props.filters.show"
            param="show"
            label="Which tenants"
            :query="{ q: filters.q }"
        />
        <FormText
            v-model="filters.q"
            label="Search tenants"
            sr-label
            type="search"
            placeholder="Search by name, phone or email"
            class="max-w-lg"
        />

        <ul v-if="tenants.data.length" class="grid gap-3 md:grid-cols-2">
            <li v-for="tenant in tenants.data" :key="tenant.id">
                <Link
                    :href="tenant.url"
                    class="group flex h-full gap-4 rounded-xl border border-border bg-card p-5 transition-colors hover:border-tyrian-400"
                >
                    <span
                        class="flex size-12 shrink-0 items-center justify-center rounded-full bg-tyrian-100 font-semibold text-tyrian-800 dark:bg-tyrian-800 dark:text-tyrian-100"
                        aria-hidden="true"
                    >
                        {{ initials(tenant.name) }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span
                            class="block text-lg font-semibold group-hover:underline group-hover:underline-offset-4"
                            >{{ tenant.name }}</span
                        >
                        <span class="block text-muted-foreground">{{
                            tenant.place ?? 'No current home'
                        }}</span>
                        <span
                            class="mt-2 flex flex-wrap items-center gap-2 text-sm"
                        >
                            <StatusBadge
                                :label="tenant.statusLabel"
                                :tone="toneFor(tenant.status)"
                            />
                            <span
                                v-if="tenant.rent"
                                class="text-muted-foreground"
                                >{{ tenant.rent }}</span
                            >
                            <span
                                v-if="tenant.status"
                                :class="
                                    tenant.balance > 0
                                        ? 'font-semibold text-bad'
                                        : 'text-good'
                                "
                                >{{ tenant.balanceLabel }}</span
                            >
                        </span>
                    </span>
                </Link>
            </li>
        </ul>
        <EmptyState
            v-else
            :icon="Users"
            :title="props.filters.q ? 'Nobody matches' : 'No tenants here yet'"
            :description="
                props.filters.q
                    ? 'Try part of their name or number.'
                    : 'Add a tenant, or turn an enquiry into one.'
            "
        />

        <Pagination
            :links="tenants.links"
            :from="tenants.from"
            :to="tenants.to"
            :total="tenants.total"
        />
    </div>
</template>
