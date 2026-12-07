<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    CircleAlert,
    Download,
    FileSpreadsheet,
    FileText,
    Info,
    LoaderCircle,
} from '@lucide/vue';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { computed, onMounted, ref, shallowRef, watch } from 'vue';
import CardRow from '@/components/admin/analytics/CardRow.vue';
import FinanceSection from '@/components/admin/analytics/FinanceSection.vue';
import InsightList from '@/components/admin/analytics/InsightList.vue';
import MaintenanceSection from '@/components/admin/analytics/MaintenanceSection.vue';
import MarketingSection from '@/components/admin/analytics/MarketingSection.vue';
import StatsFilters from '@/components/admin/analytics/StatsFilters.vue';
import VisitorsSection from '@/components/admin/analytics/VisitorsSection.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Skeleton } from '@/components/ui/skeleton';
import { relative } from '@/lib/format';
import { withQuery } from '@/lib/url';
import type {
    AnalyticsCard,
    AnalyticsData,
    AnalyticsFilters,
} from '@/types/analytics';

const props = defineProps<{
    filters: AnalyticsFilters;
    presets: { value: string; label: string }[];
    homes: { id: number; name: string }[];
    /** Worked out after the page appears (it can take a moment). */
    data?: AnalyticsData;
    can: { money: boolean };
    hasSample: boolean;
    exports: {
        csv: string;
        pdf: string;
        sections: { value: string; label: string }[];
    };
    tracking: {
        enabled: boolean;
        geoip: boolean;
        rawDays: number;
        summaryMonths: number;
        settingsUrl: string | null;
    };
}>();

/*
 * When the dates or the home change, the new figures arrive a moment after
 * the page. Until then the old ones stay on screen, faded, rather than
 * the page jumping to empty boxes and back.
 */
const last = shallowRef<AnalyticsData | null>(props.data ?? null);
watch(
    () => props.data,
    (value) => {
        if (value) {
            last.value = value;
        }
    },
);
const shown = computed(() => props.data ?? last.value);
const updating = computed(() => !props.data && last.value !== null);

/* The parts of the page. The open one is kept in the address, so a refresh or a shared link opens the same part. */
const tabs = computed(() => [
    { value: 'summary', label: 'Summary' },
    { value: 'visitors', label: 'Website visitors' },
    { value: 'marketing', label: 'Homes and enquiries' },
    ...(props.can.money ? [{ value: 'finance', label: 'Money' }] : []),
    { value: 'maintenance', label: 'Repairs and complaints' },
]);
const tab = ref('summary');

onMounted(() => {
    const wanted = window.location.hash.slice(1);

    if (tabs.value.some((t) => t.value === wanted)) {
        tab.value = wanted;
    }
});

watch(tab, (value) => {
    const url = new URL(window.location.href);
    url.hash = value === 'summary' ? '' : value;
    window.history.replaceState(window.history.state, '', url);
});

const insightsFor = (section: string) =>
    shown.value?.insights.filter((i) => i.section === section) ?? [];
const spoken = computed(() =>
    shown.value ? shown.value.insights.map((i) => i.text).join('\n\n') : '',
);

const headline = computed<AnalyticsCard[]>(() => {
    const d = shown.value;

    if (!d) {
        return [];
    }

    const pick = (cards: AnalyticsCard[] | undefined, key: string) =>
        cards?.find((c) => c.key === key);

    return [
        pick(d.visitors.cards, 'visits'),
        pick(d.visitors.cards, 'enquiries'),
        d.finance
            ? pick(d.finance.cards, 'income')
            : pick(d.maintenance.cards, 'reported'),
        pick(d.maintenance.cards, 'open'),
    ].filter((c): c is AnalyticsCard => c !== undefined);
});

const downloads = computed(() =>
    props.exports.sections.filter(
        (s) => s.value !== 'finance' || props.can.money,
    ),
);
const csvFor = (section: string) =>
    withQuery(props.exports.csv, {
        section: section === 'all' ? null : section,
    });
</script>

<template>
    <PageHeader
        title="Statistics"
        description="How the website, the homes, the money and the repairs are doing."
    >
        <template #meta>
            <p class="text-muted-foreground">
                {{ filters.long
                }}<template v-if="filters.property"
                    >,
                    {{
                        homes.find((h) => h.id === filters.property)?.name
                    }}</template
                >. Compared with {{ filters.comparedWith }}.
            </p>
        </template>
        <template #actions>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <Button variant="outline" class="min-h-11"
                        ><Download /> Download</Button
                    >
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-72">
                    <DropdownMenuLabel
                        >A spreadsheet of these figures</DropdownMenuLabel
                    >
                    <DropdownMenuItem
                        v-for="section in downloads"
                        :key="section.value"
                        as-child
                        class="min-h-10"
                    >
                        <a :href="csvFor(section.value)" download
                            ><FileSpreadsheet /> {{ section.label }}</a
                        >
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                    <DropdownMenuItem as-child class="min-h-10">
                        <a :href="exports.pdf" download
                            ><FileText /> A report to print (PDF)</a
                        >
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </template>
    </PageHeader>

    <div class="space-y-6">
        <StatsFilters
            :filters="filters"
            :presets="presets"
            :homes="homes"
            :has-sample="hasSample"
        />

        <div
            v-if="filters.sample && hasSample"
            class="flex gap-3 rounded-xl border border-warn/30 bg-warn-soft px-5 py-4 text-warn"
        >
            <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <p>
                These figures include made-up sample data, so they aren't real
                yet. Untick "Include made-up sample figures" to see only real
                ones<template v-if="tracking.settingsUrl"
                    >, or remove the sample data in
                    <Link
                        :href="`${tracking.settingsUrl}#sample`"
                        class="font-medium underline underline-offset-4"
                        >Settings</Link
                    ></template
                >.
            </p>
        </div>

        <div
            v-if="!tracking.enabled"
            class="flex gap-3 rounded-xl border border-sky-200 bg-sky-50 px-5 py-4 text-sky-900 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-200"
        >
            <Info class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <p>
                Visitor statistics are turned off, so new visits aren't being
                counted.
                <Link
                    v-if="tracking.settingsUrl"
                    :href="`${tracking.settingsUrl}#visitors`"
                    class="font-medium underline underline-offset-4"
                >
                    Turn them on in Settings
                </Link>
            </p>
        </div>

        <!-- First visit: the figures are still being worked out. -->
        <div v-if="!shown" class="space-y-6" role="status">
            <p class="flex items-center gap-2 text-muted-foreground">
                <LoaderCircle
                    class="size-5 animate-spin motion-reduce:animate-none"
                    aria-hidden="true"
                />
                Working out the figures
            </p>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Skeleton v-for="n in 4" :key="n" class="h-36 rounded-xl" />
            </div>
            <Skeleton class="h-80 rounded-2xl" />
        </div>

        <TabsRoot v-else v-model="tab" class="space-y-6">
            <TabsList
                aria-label="Parts of the statistics"
                class="-mx-1 flex gap-1 overflow-x-auto border-b border-border px-1"
            >
                <TabsTrigger
                    v-for="t in tabs"
                    :key="t.value"
                    :value="t.value"
                    class="-mb-px min-h-11 shrink-0 border-b-[3px] border-transparent px-4 text-[0.95rem] font-medium whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-ring data-[state=active]:border-gold-500 data-[state=active]:text-foreground"
                >
                    {{ t.label }}
                </TabsTrigger>
            </TabsList>

            <p
                v-if="updating"
                class="flex items-center gap-2 text-muted-foreground"
                role="status"
            >
                <LoaderCircle
                    class="size-5 animate-spin motion-reduce:animate-none"
                    aria-hidden="true"
                />
                Updating the figures for {{ filters.long }}
            </p>

            <div
                :class="
                    updating
                        ? 'pointer-events-none opacity-50 transition-opacity'
                        : 'transition-opacity'
                "
                :aria-busy="updating"
            >
                <TabsContent
                    value="summary"
                    class="space-y-6 focus-visible:outline-none"
                >
                    <CardRow
                        :cards="headline"
                        :compared-with="filters.comparedWith"
                        :columns="4"
                    />

                    <Panel title="In plain words">
                        <template #actions>
                            <ReadAloudButton
                                :text="spoken"
                                label="Read these aloud"
                            />
                        </template>
                        <div class="space-y-6">
                            <section
                                v-for="t in tabs.filter(
                                    (x) =>
                                        x.value !== 'summary' &&
                                        insightsFor(x.value).length,
                                )"
                                :key="t.value"
                            >
                                <h3 class="mb-3 font-semibold">
                                    <button
                                        type="button"
                                        class="text-primary underline underline-offset-4"
                                        @click="tab = t.value"
                                    >
                                        {{ t.label }}
                                    </button>
                                </h3>
                                <InsightList :insights="insightsFor(t.value)" />
                            </section>
                        </div>
                    </Panel>
                </TabsContent>

                <TabsContent
                    value="visitors"
                    class="focus-visible:outline-none"
                >
                    <VisitorsSection
                        :data="shown.visitors"
                        :filters="filters"
                        :insights="insightsFor('visitors')"
                        :geoip-settings-url="tracking.settingsUrl"
                    />
                </TabsContent>

                <TabsContent
                    value="marketing"
                    class="focus-visible:outline-none"
                >
                    <MarketingSection
                        :data="shown.marketing"
                        :filters="filters"
                        :insights="insightsFor('marketing')"
                    />
                </TabsContent>

                <TabsContent
                    v-if="shown.finance"
                    value="finance"
                    class="focus-visible:outline-none"
                >
                    <FinanceSection
                        :data="shown.finance"
                        :filters="filters"
                        :insights="insightsFor('finance')"
                    />
                </TabsContent>

                <TabsContent
                    value="maintenance"
                    class="focus-visible:outline-none"
                >
                    <MaintenanceSection
                        :data="shown.maintenance"
                        :filters="filters"
                        :insights="insightsFor('maintenance')"
                    />
                </TabsContent>
            </div>

            <p class="text-sm text-muted-foreground">
                Worked out {{ relative(shown.generatedAt) }}, and kept for up to
                10 minutes. Each visit's details are deleted after
                {{ tracking.rawDays }} days, and daily totals after
                {{ Math.round(tracking.summaryMonths / 12) }} years.
            </p>
        </TabsRoot>
    </div>
</template>
