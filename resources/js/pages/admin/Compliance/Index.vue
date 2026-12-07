<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CircleCheck, FileText } from '@lucide/vue';
import { computed } from 'vue';
import ComplianceDialog from '@/components/admin/ComplianceDialog.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import StatCard from '@/components/admin/StatCard.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { date } from '@/lib/format';
import { edit as editHome } from '@/routes/admin/properties';
import { COMPLIANCE_STATES } from '@/types';
import type { ComplianceRow, ContactOption } from '@/types';

type CatalogueItem = {
    type: string;
    label: string;
    short: string;
    months: number | null;
    who: string | null;
    why: string;
};

const props = defineProps<{
    homes: {
        property: { id: number; name: string; slug: string };
        items: ComplianceRow[];
        counts: Partial<Record<string, number>>;
    }[];
    totals: { ok: number; due_soon: number; overdue: number; missing: number };
    catalogue: CatalogueItem[];
    contacts: ContactOption[];
    dueSoonDays: number;
}>();

const byType = computed(() =>
    Object.fromEntries(props.catalogue.map((c) => [c.type, c])),
);

/* Everything that needs doing, most urgent first. */
const toDo = computed(() => {
    const order: Record<string, number> = {
        overdue: 0,
        missing: 1,
        due_soon: 2,
    };

    return props.homes
        .flatMap((home) =>
            home.items
                .filter((item) => item.state in order)
                .map((item) => ({ home: home.property, item })),
        )
        .sort(
            (a, b) =>
                order[a.item.state] - order[b.item.state] ||
                (a.item.expires_on ?? '').localeCompare(
                    b.item.expires_on ?? '',
                ),
        );
});

function when(item: ComplianceRow): string | null {
    if (item.state === 'not_needed') {
        return null;
    }

    if (item.expires_on) {
        return `${item.state === 'overdue' ? 'Ran out' : 'Runs out'} ${date(item.expires_on, 'long')}`;
    }

    return item.done_on ? `Done ${date(item.done_on, 'long')}` : null;
}
</script>

<template>
    <PageHeader
        title="Certificates and safety checks"
        :description="`Every certificate the law expects for each home. Anything running out in the next ${dueSoonDays} days shows as due soon, and you're reminded before then.`"
    />

    <div class="space-y-6">
        <div class="grid grid-cols-3 gap-3 sm:gap-4">
            <StatCard
                label="Out of date or missing"
                :value="totals.overdue + totals.missing"
                :tone="totals.overdue + totals.missing ? 'alert' : 'default'"
            />
            <StatCard label="Due soon" :value="totals.due_soon" />
            <StatCard label="Up to date" :value="totals.ok" />
        </div>

        <Panel title="To do">
            <ul v-if="toDo.length" class="divide-y divide-border">
                <li
                    v-for="{ home, item } in toDo"
                    :key="`${home.id}-${item.type}`"
                    class="flex flex-wrap items-center justify-between gap-3 py-3"
                >
                    <span class="min-w-0">
                        <span class="block font-medium">{{ item.label }}</span>
                        <span
                            class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground"
                        >
                            <StatusBadge
                                :label="COMPLIANCE_STATES[item.state].label"
                                :tone="COMPLIANCE_STATES[item.state].tone"
                            />
                            {{ home.name
                            }}<template v-if="when(item)"
                                >. {{ when(item) }}</template
                            >
                        </span>
                    </span>
                    <ComplianceDialog
                        :property-slug="home.slug"
                        :property-name="home.name"
                        :item="item"
                        :months="byType[item.type]?.months ?? null"
                        :who="byType[item.type]?.who ?? null"
                        :contacts="contacts"
                        :label="item.state === 'missing' ? 'Add' : 'Update'"
                        variant="default"
                    />
                </li>
            </ul>
            <p v-else class="flex items-center gap-2 font-medium text-good">
                <CircleCheck class="size-5" aria-hidden="true" /> Nothing to do.
                Every certificate is up to date.
            </p>
        </Panel>

        <div class="grid gap-6 xl:grid-cols-2 xl:items-start">
            <Panel
                v-for="home in homes"
                :key="home.property.id"
                :title="home.property.name"
            >
                <template #actions>
                    <Link
                        :href="editHome.url(home.property.slug)"
                        class="text-sm font-medium text-primary underline underline-offset-4"
                        >About the home</Link
                    >
                </template>
                <ul class="divide-y divide-border">
                    <li
                        v-for="item in home.items"
                        :key="item.type"
                        class="flex flex-wrap items-start justify-between gap-3 py-3"
                    >
                        <span class="min-w-0">
                            <span class="block font-medium">{{
                                item.short
                            }}</span>
                            <span
                                class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground"
                            >
                                <StatusBadge
                                    :label="COMPLIANCE_STATES[item.state].label"
                                    :tone="COMPLIANCE_STATES[item.state].tone"
                                />
                                <template v-if="when(item)">{{
                                    when(item)
                                }}</template>
                            </span>
                            <span
                                v-if="item.documents?.length"
                                class="mt-1 flex flex-wrap gap-x-4 text-sm"
                            >
                                <a
                                    v-for="doc in item.documents"
                                    :key="doc.id"
                                    :href="doc.url"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 text-primary underline underline-offset-4"
                                >
                                    <FileText
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    Copy
                                </a>
                            </span>
                        </span>
                        <ComplianceDialog
                            :property-slug="home.property.slug"
                            :property-name="home.property.name"
                            :item="item"
                            :months="byType[item.type]?.months ?? null"
                            :who="byType[item.type]?.who ?? null"
                            :contacts="contacts"
                            :label="item.state === 'missing' ? 'Add' : 'Update'"
                        />
                    </li>
                </ul>
            </Panel>
        </div>

        <Panel title="What each one is">
            <dl class="grid gap-5 md:grid-cols-2">
                <div v-for="c in catalogue" :key="c.type">
                    <dt class="font-semibold">{{ c.label }}</dt>
                    <dd class="mt-1">{{ c.why }}</dd>
                    <dd class="mt-1 text-sm text-muted-foreground">
                        <template v-if="c.months"
                            >Every
                            {{
                                c.months % 12 === 0
                                    ? c.months === 12
                                        ? 'year'
                                        : `${c.months / 12} years`
                                    : `${c.months} months`
                            }}.</template
                        >
                        <template v-else>Once.</template>
                        <template v-if="c.who"> Done by: {{ c.who }}.</template>
                    </dd>
                </div>
            </dl>
        </Panel>
    </div>
</template>
