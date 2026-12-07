<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CalendarDays, Check, Phone, X } from '@lucide/vue';
import { computed } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import FilterTabs from '@/components/admin/FilterTabs.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import ViewingDialog from '@/components/admin/ViewingDialog.vue';
import { Button } from '@/components/ui/button';
import { telUrl } from '@/lib/contact';
import { date } from '@/lib/format';
import { toneFor } from '@/lib/ui';
import { destroy, update } from '@/routes/admin/viewings';
import type { HomeOption, Option, Paginated } from '@/types';

type ViewingRow = {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    startsAt: string;
    minutes: number | null;
    status: string;
    statusLabel: string;
    property: string | null;
    room: string | null;
    notes: string | null;
    enquiryUrl: string | null;
};

const props = defineProps<{
    viewings: Paginated<ViewingRow>;
    past: boolean;
    homes: HomeOption[];
    statuses: Option[];
}>();

/* Viewings grouped by day, in the order they come. */
const days = computed(() => {
    const groups = new Map<string, ViewingRow[]>();

    for (const viewing of props.viewings.data) {
        const day = viewing.startsAt.slice(0, 10);
        groups.set(day, [...(groups.get(day) ?? []), viewing]);
    }

    return [...groups.entries()].map(([day, items]) => ({ day, items }));
});

function setStatus(viewing: ViewingRow, status: string): void {
    router.put(update.url(viewing.id), { status }, { preserveScroll: true });
}
</script>

<template>
    <PageHeader
        title="Viewings"
        description="People coming to see a room or home."
    >
        <template #actions>
            <ViewingDialog :homes="homes" />
        </template>
    </PageHeader>

    <div class="space-y-5">
        <FilterTabs
            :options="[
                { value: null, label: 'Coming up' },
                { value: '1', label: 'Past' },
            ]"
            :current="past ? '1' : null"
            param="past"
            label="Which viewings"
        />

        <section
            v-for="group in days"
            :key="group.day"
            :aria-labelledby="`day-${group.day}`"
        >
            <h2 :id="`day-${group.day}`" class="mb-3 text-lg font-semibold">
                {{ date(group.day, 'weekday') }}
            </h2>
            <ul class="space-y-3">
                <li
                    v-for="v in group.items"
                    :key="v.id"
                    class="flex flex-wrap items-start justify-between gap-4 rounded-xl border border-border bg-card p-5"
                >
                    <div class="flex min-w-0 gap-4">
                        <p
                            class="tabular w-20 shrink-0 text-xl font-semibold text-tyrian-800 dark:text-tyrian-100"
                        >
                            {{ date(v.startsAt, 'time') }}
                        </p>
                        <div class="min-w-0">
                            <p class="text-lg font-semibold">{{ v.name }}</p>
                            <p class="text-muted-foreground">
                                {{
                                    v.room
                                        ? `${v.room} at ${v.property}`
                                        : v.property
                                }}<template v-if="v.minutes"
                                    >, {{ v.minutes }} minutes</template
                                >
                            </p>
                            <p v-if="v.notes" class="mt-1">{{ v.notes }}</p>
                            <p
                                class="mt-2 flex flex-wrap items-center gap-3 text-sm"
                            >
                                <StatusBadge
                                    :label="v.statusLabel"
                                    :tone="toneFor(v.status)"
                                />
                                <Link
                                    v-if="v.enquiryUrl"
                                    :href="v.enquiryUrl"
                                    class="font-medium text-primary underline underline-offset-4"
                                    >Their enquiry</Link
                                >
                            </p>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-if="telUrl(v.phone)"
                            as-child
                            variant="outline"
                            size="sm"
                            class="min-h-10"
                        >
                            <a :href="telUrl(v.phone) ?? undefined"
                                ><Phone /> Call</a
                            >
                        </Button>
                        <template v-if="v.status === 'booked'">
                            <Button
                                variant="outline"
                                size="sm"
                                class="min-h-10"
                                @click="setStatus(v, 'done')"
                                ><Check /> They came</Button
                            >
                            <Button
                                v-if="past"
                                variant="outline"
                                size="sm"
                                class="min-h-10"
                                @click="setStatus(v, 'no_show')"
                                ><X /> Didn't come</Button
                            >
                            <ConfirmButton
                                v-else
                                :href="update.url(v.id)"
                                method="put"
                                :data="{ status: 'cancelled' }"
                                :title="`Cancel the viewing with ${v.name}?`"
                                description="Let them know you've cancelled. It stays in the list as cancelled."
                                confirm-label="Cancel viewing"
                                cancel-label="Keep it"
                                variant="ghost"
                                size="sm"
                                danger
                                label="Cancel"
                            />
                        </template>
                        <ConfirmButton
                            v-else
                            :href="destroy.url(v.id)"
                            method="delete"
                            title="Remove this viewing?"
                            confirm-label="Remove"
                            variant="ghost"
                            size="sm"
                            danger
                            label="Remove"
                        />
                    </div>
                </li>
            </ul>
        </section>

        <EmptyState
            v-if="!viewings.data.length"
            :icon="CalendarDays"
            :title="past ? 'No past viewings' : 'No viewings coming up'"
            description="Book one from an enquiry, or with the button above."
        />

        <Pagination
            :links="viewings.links"
            :from="viewings.from"
            :to="viewings.to"
            :total="viewings.total"
        />
    </div>
</template>
