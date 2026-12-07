<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BedDouble,
    CalendarDays,
    ExternalLink,
    Plus,
    Wrench,
} from '@lucide/vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import HomeImage from '@/components/site/HomeImage.vue';
import { Button } from '@/components/ui/button';
import { date, plural } from '@/lib/format';
import { create } from '@/routes/admin/properties';
import { index as complianceIndex } from '@/routes/admin/compliance';
import type { ArtKind, Image } from '@/types';

type HomeRow = {
    id: number;
    slug: string;
    name: string;
    area: string | null;
    letType: 'rooms' | 'whole' | 'short_stay';
    letTypeLabel: string;
    status: 'draft' | 'published' | 'archived';
    availability: string;
    bedrooms: number;
    rooms: number;
    roomsLet: number;
    roomsFree: number;
    rent: string | null;
    openIssues: number;
    certificates: Partial<
        Record<'ok' | 'due_soon' | 'overdue' | 'missing' | 'not_needed', number>
    >;
    nextStay: { guest: string; checkIn: string } | null;
    image: Image | null;
    art: ArtKind | null;
    publicUrl: string | null;
    url: string;
};

defineProps<{
    homes: HomeRow[];
    archived: { id: number; name: string; url: string }[];
}>();

function certificateNote(home: HomeRow): { text: string; bad: boolean } | null {
    const late =
        (home.certificates.overdue ?? 0) + (home.certificates.missing ?? 0);
    const soon = home.certificates.due_soon ?? 0;

    if (late) {
        return {
            text: `${plural(late, 'certificate')} out of date or missing`,
            bad: true,
        };
    }

    return soon
        ? { text: `${plural(soon, 'certificate')} due soon`, bad: false }
        : null;
}
</script>

<template>
    <PageHeader
        title="Homes"
        description="Each home's rooms, photos, website listing and certificates."
    >
        <template #actions>
            <Button as-child class="min-h-11">
                <Link :href="create.url()"><Plus /> Add a home</Link>
            </Button>
        </template>
    </PageHeader>

    <ul class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        <li
            v-for="home in homes"
            :key="home.id"
            class="flex flex-col overflow-hidden rounded-2xl border border-border bg-card"
        >
            <Link
                :href="home.url"
                class="group block"
                :aria-label="`${home.name}: change details`"
            >
                <div class="aspect-[16/9] overflow-hidden bg-tyrian-900">
                    <HomeImage
                        :image="home.image"
                        :art="home.art"
                        sizes="(min-width: 1280px) 30vw, (min-width: 768px) 45vw, 95vw"
                    />
                </div>
            </Link>
            <div class="flex flex-1 flex-col p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="text-xl font-semibold">
                            <Link
                                :href="home.url"
                                class="hover:underline hover:underline-offset-4"
                                >{{ home.name }}</Link
                            >
                        </h2>
                        <p class="text-muted-foreground">
                            {{
                                [home.area, home.letTypeLabel]
                                    .filter(Boolean)
                                    .join(', ')
                            }}
                        </p>
                    </div>
                    <StatusBadge
                        :label="
                            home.status === 'published'
                                ? 'On the website'
                                : 'Draft, not on the website'
                        "
                        :tone="home.status === 'published' ? 'good' : 'neutral'"
                    />
                </div>

                <ul class="mt-4 space-y-2">
                    <li
                        v-if="home.letType === 'rooms'"
                        class="flex items-center gap-2"
                    >
                        <BedDouble
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        {{ home.roomsLet }} of
                        {{ plural(home.rooms, 'room') }} let<template
                            v-if="home.roomsFree"
                            >, {{ home.roomsFree }} free</template
                        >
                    </li>
                    <li
                        v-if="home.rent"
                        class="flex items-center gap-2 text-muted-foreground"
                    >
                        <span
                            class="inline-block size-4 shrink-0 text-center font-semibold"
                            aria-hidden="true"
                            >£</span
                        >{{ home.rent }}
                    </li>
                    <li v-if="home.nextStay" class="flex items-center gap-2">
                        <CalendarDays
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        Next stay: {{ home.nextStay.guest }},
                        {{ date(home.nextStay.checkIn, 'shortWeekday') }}
                    </li>
                    <li
                        v-if="home.openIssues"
                        class="flex items-center gap-2 font-medium text-warn"
                    >
                        <Wrench class="size-4 shrink-0" aria-hidden="true" />
                        {{ plural(home.openIssues, 'open repair') }}
                    </li>
                    <li
                        v-if="certificateNote(home)"
                        class="flex items-center gap-2 font-medium"
                        :class="
                            certificateNote(home)?.bad
                                ? 'text-bad'
                                : 'text-warn'
                        "
                    >
                        <AlertTriangle
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <Link
                            :href="complianceIndex.url()"
                            class="underline underline-offset-4"
                            >{{ certificateNote(home)?.text }}</Link
                        >
                    </li>
                </ul>

                <div class="mt-auto flex flex-wrap gap-2 pt-5">
                    <Button as-child variant="outline" class="min-h-10">
                        <Link :href="home.url">Change details</Link>
                    </Button>
                    <Button
                        v-if="home.publicUrl"
                        as-child
                        variant="ghost"
                        class="min-h-10"
                    >
                        <a :href="home.publicUrl" target="_blank" rel="noopener"
                            ><ExternalLink /> On the website</a
                        >
                    </Button>
                </div>
            </div>
        </li>
    </ul>

    <Panel
        v-if="archived.length"
        title="Archived homes"
        description="Hidden from the website, with their history kept."
        class="mt-8"
    >
        <ul class="flex flex-wrap gap-x-6 gap-y-2">
            <li v-for="home in archived" :key="home.id">
                <Link
                    :href="home.url"
                    class="text-primary underline underline-offset-4"
                    >{{ home.name }}</Link
                >
            </li>
        </ul>
    </Panel>
</template>
