<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ExternalLink, Eye, EyeOff, FileText } from '@lucide/vue';
import { computed, ref } from 'vue';
import ComplianceDialog from '@/components/admin/ComplianceDialog.vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import HomeAddressForm from '@/components/admin/home/HomeAddressForm.vue';
import HomeBasicsForm from '@/components/admin/home/HomeBasicsForm.vue';
import HomeCreateForm from '@/components/admin/home/HomeCreateForm.vue';
import HomeLettingForm from '@/components/admin/home/HomeLettingForm.vue';
import HomeListingForm from '@/components/admin/home/HomeListingForm.vue';
import ShortStayCalendar from '@/components/admin/home/ShortStayCalendar.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import PhotoManager from '@/components/admin/PhotoManager.vue';
import RoomEditor from '@/components/admin/RoomEditor.vue';
import type { RoomRow } from '@/components/admin/RoomEditor.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { date } from '@/lib/format';
import { destroy, index, update } from '@/routes/admin/properties';
import { COMPLIANCE_STATES } from '@/types';
import type {
    AreaOption,
    ComplianceRow,
    HomeDetail,
    HomeOptions,
    Image,
} from '@/types';

const props = defineProps<{
    home: HomeDetail | null;
    rooms?: RoomRow[];
    photos?: Image[];
    compliance?: ComplianceRow[];
    documents?: { id: number; title: string; url: string }[];
    areas: AreaOption[];
    options: HomeOptions;
}>();

const notes = useForm({ private_notes: props.home?.private_notes ?? '' });

function saveNotes(): void {
    if (props.home) {
        notes
            .transform((data) => ({
                private_notes: data.private_notes.trim() || null,
            }))
            .put(update.url(props.home.slug), { preserveScroll: true });
    }
}

function setStatus(status: 'draft' | 'published'): void {
    if (props.home) {
        router.put(
            update.url(props.home.slug),
            { status },
            { preserveScroll: true },
        );
    }
}

const addingRoom = ref(false);
const roomAvailability = computed(() =>
    props.options.availability.filter((a) => a.value !== 'coming_soon'),
);
const catalogue = computed(() =>
    Object.fromEntries(props.options.compliance.map((c) => [c.value, c])),
);

/* Short stays only, or a whole home that also takes them: nightly prices and an Airbnb calendar. */
const takesShortStays = computed(
    () => props.home?.let_type === 'short_stay' || !!props.home?.flexible,
);
const lettingTitle = computed(() =>
    props.home?.let_type === 'short_stay'
        ? 'Prices'
        : props.home?.flexible
          ? 'Rent and prices'
          : 'Rent',
);

const sections = computed(() => {
    const letType = props.home?.let_type;

    return [
        { id: 'basics', label: 'The basics' },
        { id: 'letting', label: lettingTitle.value },
        { id: 'address', label: 'Address and map' },
        { id: 'listing', label: 'On the website' },
        ...(letType === 'rooms' ? [{ id: 'rooms', label: 'Rooms' }] : []),
        { id: 'photos', label: 'Photos' },
        ...(takesShortStays.value
            ? [{ id: 'calendar', label: 'Airbnb calendar' }]
            : []),
        { id: 'certificates', label: 'Certificates' },
        { id: 'documents', label: 'Documents' },
        { id: 'notes', label: 'Private notes' },
    ];
});
</script>

<template>
    <template v-if="!home">
        <PageHeader
            title="Add a home"
            description="Start with the basics. You can add rooms, photos and the website text next."
            :back="{ href: index.url(), label: 'Homes' }"
        />
        <HomeCreateForm :areas="areas" :options="options" />
    </template>

    <template v-else>
        <PageHeader
            :title="home.name"
            :back="{ href: index.url(), label: 'Homes' }"
        >
            <template #meta>
                <StatusBadge
                    :label="
                        home.status === 'published'
                            ? 'On the website'
                            : home.status === 'archived'
                              ? 'Archived'
                              : 'Draft, not on the website'
                    "
                    :tone="home.status === 'published' ? 'good' : 'neutral'"
                />
                <StatusBadge
                    v-if="home.isSample"
                    label="Made-up sample"
                    tone="neutral"
                />
            </template>
            <template #actions>
                <Button
                    v-if="home.status !== 'published'"
                    class="min-h-10"
                    @click="setStatus('published')"
                    ><Eye /> Put on the website</Button
                >
                <template v-else>
                    <Button
                        variant="outline"
                        class="min-h-10"
                        @click="setStatus('draft')"
                        ><EyeOff /> Take off the website</Button
                    >
                    <Button as-child variant="outline" class="min-h-10">
                        <a :href="home.publicUrl" target="_blank" rel="noopener"
                            ><ExternalLink /> View</a
                        >
                    </Button>
                </template>
            </template>
        </PageHeader>

        <div class="grid gap-6 lg:grid-cols-[12rem_minmax(0,1fr)]">
            <nav
                aria-label="Sections of this page"
                class="lg:sticky lg:top-20 lg:self-start"
            >
                <ul class="flex flex-wrap gap-2 lg:flex-col lg:gap-1">
                    <li v-for="section in sections" :key="section.id">
                        <a
                            :href="`#${section.id}`"
                            class="block rounded-lg border border-border px-3 py-2 text-sm font-medium hover:bg-muted lg:border-0 lg:text-base"
                        >
                            {{ section.label }}
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="min-w-0 space-y-6">
                <Panel id="basics" title="The basics" class="scroll-mt-20">
                    <HomeBasicsForm
                        :home="home"
                        :areas="areas"
                        :options="options"
                    />
                </Panel>

                <Panel id="letting" :title="lettingTitle" class="scroll-mt-20">
                    <HomeLettingForm :home="home" :options="options" />
                    <p
                        v-if="home.hiddenRooms"
                        class="mt-5 rounded-lg border border-border bg-muted/40 p-4 text-[0.95rem]"
                    >
                        {{
                            home.hiddenRooms === 1
                                ? 'This home has 1 room'
                                : `This home has ${home.hiddenRooms} rooms`
                        }}
                        from when it was let room by room. They're kept, with
                        their history, but hidden from the website while it's
                        let as a whole. Choose "Rooms to rent" under The basics
                        to let them again.
                    </p>
                </Panel>

                <Panel
                    id="address"
                    title="Address and map"
                    class="scroll-mt-20"
                >
                    <HomeAddressForm :home="home" />
                </Panel>

                <Panel
                    id="listing"
                    title="On the website"
                    description="What people see on the home's page."
                    class="scroll-mt-20"
                >
                    <HomeListingForm :home="home" :options="options" />
                </Panel>

                <Panel
                    v-if="home.let_type === 'rooms'"
                    id="rooms"
                    title="Rooms"
                    class="scroll-mt-20"
                >
                    <div class="space-y-4">
                        <RoomEditor
                            v-for="room in rooms ?? []"
                            :key="room.id"
                            :room="room"
                            :property-slug="home.slug"
                            :room-types="options.roomTypes"
                            :availability="roomAvailability"
                        />
                        <p v-if="!rooms?.length" class="text-muted-foreground">
                            No rooms yet. Add each room you let.
                        </p>
                        <div v-if="addingRoom">
                            <h3 class="mb-3 text-lg font-semibold">
                                Add a room
                            </h3>
                            <RoomEditor
                                :room="null"
                                :property-slug="home.slug"
                                :room-types="options.roomTypes"
                                :availability="roomAvailability"
                                @added="addingRoom = false"
                            />
                        </div>
                        <Button
                            v-else
                            variant="outline"
                            class="min-h-11"
                            @click="addingRoom = true"
                            >Add a room</Button
                        >
                    </div>
                </Panel>

                <Panel
                    id="photos"
                    title="Photos of the home"
                    description="The first photo is the main one. Room photos go with each room."
                    class="scroll-mt-20"
                >
                    <PhotoManager
                        owner-type="property"
                        :owner-id="home.id"
                        :photos="photos ?? []"
                    />
                </Panel>

                <Panel
                    v-if="takesShortStays"
                    id="calendar"
                    title="Airbnb calendar"
                    class="scroll-mt-20"
                >
                    <ShortStayCalendar :home="home" />
                </Panel>

                <Panel
                    id="certificates"
                    title="Certificates and safety checks"
                    class="scroll-mt-20"
                >
                    <ul class="divide-y divide-border">
                        <li
                            v-for="item in compliance ?? []"
                            :key="item.type"
                            class="flex flex-wrap items-center justify-between gap-3 py-3"
                        >
                            <span class="min-w-0">
                                <span class="block font-medium">{{
                                    item.label
                                }}</span>
                                <span
                                    class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground"
                                >
                                    <StatusBadge
                                        :label="
                                            COMPLIANCE_STATES[item.state].label
                                        "
                                        :tone="
                                            COMPLIANCE_STATES[item.state].tone
                                        "
                                    />
                                    <template
                                        v-if="
                                            item.expires_on &&
                                            item.state !== 'not_needed'
                                        "
                                        >Runs out
                                        {{
                                            date(item.expires_on, 'long')
                                        }}</template
                                    >
                                </span>
                            </span>
                            <ComplianceDialog
                                :property-slug="home.slug"
                                :property-name="home.name"
                                :item="item"
                                :months="catalogue[item.type]?.months ?? null"
                                :who="catalogue[item.type]?.who ?? null"
                                :label="
                                    item.state === 'missing' ? 'Add' : 'Update'
                                "
                            />
                        </li>
                    </ul>
                </Panel>

                <Panel id="documents" title="Documents" class="scroll-mt-20">
                    <ul v-if="documents?.length" class="space-y-2">
                        <li v-for="doc in documents" :key="doc.id">
                            <a
                                :href="doc.url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-start gap-2 text-primary underline underline-offset-4"
                            >
                                <FileText
                                    class="mt-0.5 size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {{ doc.title }}
                            </a>
                        </li>
                    </ul>
                    <p v-else class="text-muted-foreground">
                        No documents for this home yet. Add leases, insurance
                        and plans on the Documents page.
                    </p>
                </Panel>

                <Panel
                    id="notes"
                    title="Private notes"
                    description="Only people who sign in here can see these."
                    class="scroll-mt-20"
                >
                    <form class="space-y-4" @submit.prevent="saveNotes">
                        <FormTextarea
                            v-model="notes.private_notes"
                            label="Notes"
                            sr-label
                            :rows="5"
                            :maxlength="10000"
                            :error="notes.errors.private_notes"
                        />
                        <Button
                            type="submit"
                            class="min-h-11"
                            :disabled="notes.processing"
                            >Save notes</Button
                        >
                    </form>
                </Panel>

                <div class="pt-2">
                    <ConfirmButton
                        v-if="home.status !== 'archived'"
                        :href="destroy.url(home.slug)"
                        method="delete"
                        :title="`Archive ${home.name}?`"
                        description="It comes off the website and out of the lists. Its history, payments and documents are kept."
                        confirm-label="Archive"
                        variant="ghost"
                        danger
                        label="Archive this home"
                    />
                    <Link
                        v-else
                        :href="index.url()"
                        class="text-primary underline underline-offset-4"
                        >Back to homes</Link
                    >
                </div>
            </div>
        </div>
    </template>
</template>
