<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Check,
    Copy,
    EyeOff,
    Phone,
    Sparkles,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormMoney from '@/components/admin/form/FormMoney.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import PhotoPicker from '@/components/PhotoPicker.vue';
import Prose from '@/components/Prose.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';
import { Button } from '@/components/ui/button';
import { copyText } from '@/lib/clipboard';
import { telUrl } from '@/lib/contact';
import { count, date, poundsInput } from '@/lib/format';
import { toneFor } from '@/lib/ui';
import { destroy, index, update } from '@/routes/admin/issues';
import { store as storePhotos } from '@/routes/admin/issues/photos';
import { store as storeUpdate } from '@/routes/admin/issues/updates';
import type {
    ContactOption,
    HintedOption,
    HomeOption,
    Image,
    IssueRow,
    Option,
    Summary,
    TenancyOption,
    UserOption,
} from '@/types';

const props = defineProps<{
    issue: IssueRow & {
        description: string;
        summary: Summary | null;
        location: string | null;
        accessNotes: string | null;
        source: string;
        sourceLabel: string;
        reporter: {
            name: string | null;
            phone: string | null;
            email: string | null;
        };
        acknowledgedAt: string | null;
        resolvedAt: string | null;
        costEstimate: number | null;
        costFinal: number | null;
        propertyId: number | null;
        roomId: number | null;
        tenancyId: number | null;
        contactId: number | null;
        assignedTo: number | null;
        category: string;
        tenant: {
            name: string;
            firstName: string;
            phone: string | null;
            url: string;
            portalUrl: string | null;
        } | null;
        contact: {
            name: string;
            phone: string | null;
            email: string | null;
        } | null;
    };
    updates: {
        id: number;
        type: 'status' | 'note' | 'reply' | 'tenant' | string;
        body: string | null;
        meta: { from?: string; to?: string } | null;
        visible: boolean;
        who: string | null;
        at: string;
    }[];
    photos: Image[];
    messages: { id: number; from: string | null; at: string; url: string }[];
    expenses: {
        id: number;
        description: string;
        amount: string;
        paid: boolean;
    }[];
    homes: HomeOption[];
    tenancies: TenancyOption[];
    contacts: ContactOption[];
    users: UserOption[];
    options: {
        repairCategories: Option[];
        complaintCategories: Option[];
        priorities: HintedOption[];
        statuses: Option[];
        sources: Option[];
    };
}>();

const id = computed(() => props.issue.id);
const isRepair = computed(() => props.issue.kind === 'repair');
const statusLabel = (value: string | undefined) =>
    props.options.statuses.find((s) => s.value === value)?.label ?? value ?? '';

/* The steps a repair goes through. "Waiting" is a pause, shown beside the steps. */
const steps = [
    { value: 'new', label: 'Reported' },
    { value: 'acknowledged', label: 'Seen, tenant told' },
    { value: 'scheduled', label: 'Booked in' },
    { value: 'in_progress', label: 'Being fixed' },
    { value: 'resolved', label: 'Fixed' },
    { value: 'closed', label: 'Closed' },
];
const stepIndex = computed(() => {
    const at = steps.findIndex((s) => s.value === props.issue.status);

    return at === -1 ? 3 : at; // waiting sits with "being fixed"
});
const next = computed(
    () =>
        ({
            new: {
                status: 'acknowledged',
                label: "I've seen it and told the tenant",
            },
            acknowledged: { status: 'scheduled', label: "It's booked in" },
            scheduled: { status: 'in_progress', label: "It's being fixed" },
            in_progress: { status: 'resolved', label: "It's fixed" },
            waiting: { status: 'in_progress', label: 'Work has started again' },
            resolved: { status: 'closed', label: 'Close it' },
            closed: { status: 'acknowledged', label: 'Open it again' },
        })[props.issue.status] ?? null,
);

const statusForm = useForm({ status: '', status_note: '', tell_tenant: true });
function moveTo(status: string): void {
    statusForm.status = status;
    statusForm.put(update.url(id.value), {
        preserveScroll: true,
        onSuccess: () => statusForm.reset(),
    });
}

/* Notes, replies and what the tenant said, all in one history. */
const noteForm = useForm({ type: 'note', body: '', visible_to_tenant: false });
function addNote(): void {
    noteForm.post(storeUpdate.url(id.value), {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });
}
const updateTitle = (u: (typeof props.updates)[number]) =>
    ({
        status: `Now: ${statusLabel(u.meta?.to)}`,
        note: 'Note',
        reply: 'Reply to the tenant',
        tenant: 'From the tenant',
    })[u.type] ?? 'Update';

/* Who is fixing it, when, and what it costs. */
const fixForm = useForm({
    contact_id: props.issue.contactId,
    assigned_to: props.issue.assignedTo,
    scheduled_for: props.issue.scheduledFor
        ? props.issue.scheduledFor.slice(0, 16)
        : '',
    cost_estimate: poundsInput(props.issue.costEstimate),
    cost_final: poundsInput(props.issue.costFinal),
});
function saveFix(): void {
    fixForm
        .transform((data) => ({
            ...data,
            scheduled_for: data.scheduled_for || null,
        }))
        .put(update.url(id.value), { preserveScroll: true });
}

/* The details, in case something was logged wrongly. */
const editing = ref(false);
const detailForm = useForm({
    title: props.issue.title,
    category: props.issue.category,
    priority: props.issue.priority,
    property_id: props.issue.propertyId,
    room_id: props.issue.roomId,
    tenancy_id: props.issue.tenancyId,
    location: props.issue.location ?? '',
    access_notes: props.issue.accessNotes ?? '',
    description: props.issue.description,
});
const categories = computed(() =>
    isRepair.value
        ? props.options.repairCategories
        : props.options.complaintCategories,
);
const rooms = computed(
    () => props.homes.find((h) => h.id === detailForm.property_id)?.rooms ?? [],
);
function saveDetails(): void {
    detailForm.put(update.url(id.value), {
        preserveScroll: true,
        onSuccess: () => (editing.value = false),
    });
}

const photoForm = useForm({ photos: [] as File[] });
const photoError = computed(
    () =>
        Object.entries(photoForm.errors).find(([key]) =>
            key.startsWith('photos'),
        )?.[1] ?? null,
);
function uploadPhotos(): void {
    photoForm.post(storePhotos.url(id.value), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => photoForm.reset(),
    });
}

const spokenSummary = computed(() =>
    [props.issue.summary?.ask ?? '', ...(props.issue.summary?.points ?? [])]
        .filter(Boolean)
        .join('. '),
);
</script>

<template>
    <PageHeader
        :title="issue.title"
        :description="`${issue.reference}, ${issue.categoryLabel}. Reported ${date(issue.reportedAt, 'dateTime')} (${issue.sourceLabel}).`"
        :head-title="`${issue.reference} ${issue.title}`"
        :back="{ href: index.url(), label: 'Repairs and complaints' }"
    >
        <template #meta>
            <StatusBadge
                :label="issue.priorityLabel"
                :status="issue.priority"
            />
            <StatusBadge
                :label="issue.statusLabel"
                :tone="toneFor(issue.status)"
            />
        </template>
    </PageHeader>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div
                v-if="issue.hazard && issue.open"
                class="flex gap-3 rounded-xl border-2 border-bad/40 bg-bad-soft p-5"
                role="alert"
            >
                <AlertTriangle
                    class="mt-0.5 size-6 shrink-0 text-bad"
                    aria-hidden="true"
                />
                <p>
                    <strong class="block text-lg text-bad"
                        >This could be a safety problem</strong
                    >
                    Make it safe first. Emergencies must be made safe within 24
                    hours, even if the full repair comes later.
                </p>
            </div>

            <Panel title="Where it's up to">
                <ol class="grid gap-2 sm:grid-cols-6" aria-label="Steps">
                    <li
                        v-for="(step, i) in steps"
                        :key="step.value"
                        class="flex items-center gap-2 sm:flex-col sm:items-start sm:gap-1.5"
                        :aria-current="i === stepIndex ? 'step' : undefined"
                    >
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full border-2 text-sm font-semibold"
                            :class="
                                i < stepIndex
                                    ? 'border-tyrian-600 bg-tyrian-600 text-white dark:border-tyrian-300 dark:bg-tyrian-300 dark:text-tyrian-950'
                                    : i === stepIndex
                                      ? 'border-tyrian-600 text-tyrian-700 dark:border-tyrian-300 dark:text-tyrian-200'
                                      : 'border-border text-muted-foreground'
                            "
                        >
                            <Check
                                v-if="i < stepIndex"
                                class="size-4"
                                aria-hidden="true"
                            />
                            <template v-else>{{ i + 1 }}</template>
                        </span>
                        <span
                            class="text-sm"
                            :class="
                                i === stepIndex
                                    ? 'font-semibold'
                                    : 'text-muted-foreground'
                            "
                            >{{ step.label }}</span
                        >
                    </li>
                </ol>
                <p
                    v-if="issue.status === 'waiting'"
                    class="mt-4 rounded-lg bg-warn-soft px-4 py-2 font-medium text-warn"
                >
                    Paused: waiting for parts or access.
                </p>

                <form
                    class="mt-6 space-y-4 border-t border-border pt-5"
                    @submit.prevent="next && moveTo(next.status)"
                >
                    <FormText
                        v-model="statusForm.status_note"
                        label="Add a note about this step"
                        placeholder="For example: plumber coming Thursday morning"
                        optional
                    />
                    <FormCheck
                        v-model="statusForm.tell_tenant"
                        label="Show this on the tenant's page"
                    />
                    <div class="flex flex-wrap gap-2">
                        <Button
                            v-if="next"
                            type="submit"
                            class="min-h-11"
                            :disabled="statusForm.processing"
                        >
                            {{ next.label }}
                        </Button>
                        <Button
                            v-if="issue.open && issue.status !== 'waiting'"
                            type="button"
                            variant="outline"
                            class="min-h-11"
                            :disabled="statusForm.processing"
                            @click="moveTo('waiting')"
                        >
                            Waiting for parts or access
                        </Button>
                    </div>
                </form>
            </Panel>

            <Panel title="What's wrong">
                <template #actions>
                    <ReadAloudButton
                        :text="spokenSummary || issue.description"
                    />
                </template>
                <div
                    v-if="issue.summary && !issue.summary.already_short"
                    class="mb-5 space-y-3"
                >
                    <p v-if="issue.summary.ask" class="text-lg font-medium">
                        {{ issue.summary.ask }}
                    </p>
                    <ul class="space-y-2 text-lg">
                        <li
                            v-for="(point, i) in issue.summary.points"
                            :key="i"
                            class="flex gap-3"
                        >
                            <span
                                class="mt-3 size-2 shrink-0 rounded-full bg-gold-500"
                                aria-hidden="true"
                            />
                            {{ point }}
                        </li>
                    </ul>
                    <p
                        class="flex items-center gap-1.5 text-sm text-muted-foreground"
                    >
                        <Sparkles
                            v-if="issue.summary.source === 'claude'"
                            class="size-4"
                            aria-hidden="true"
                        />
                        The short version of
                        {{ count(issue.summary.words) }} words.
                    </p>
                </div>
                <details
                    :open="!issue.summary || issue.summary.already_short"
                    class="group"
                >
                    <summary
                        class="inline-flex min-h-11 cursor-pointer items-center font-medium text-primary underline underline-offset-4"
                    >
                        <span class="group-open:hidden"
                            >Show the full description</span
                        >
                        <span class="hidden group-open:inline"
                            >The full description</span
                        >
                    </summary>
                    <Prose :text="issue.description" class="mt-3" />
                </details>
                <dl
                    v-if="issue.location || issue.accessNotes"
                    class="mt-5 grid gap-4 border-t border-border pt-5 sm:grid-cols-2"
                >
                    <div v-if="issue.location">
                        <dt class="text-sm text-muted-foreground">
                            Where in the home
                        </dt>
                        <dd class="font-medium">{{ issue.location }}</dd>
                    </div>
                    <div v-if="issue.accessNotes">
                        <dt class="text-sm text-muted-foreground">
                            Getting in
                        </dt>
                        <dd class="font-medium">{{ issue.accessNotes }}</dd>
                    </div>
                </dl>
            </Panel>

            <Panel title="History">
                <ol
                    v-if="updates.length"
                    class="space-y-5 border-l-2 border-gold-300 pl-5 dark:border-gold-700"
                >
                    <li v-for="u in updates" :key="u.id">
                        <p
                            class="flex flex-wrap items-center gap-x-2 font-semibold"
                        >
                            {{ updateTitle(u) }}
                            <span
                                v-if="!u.visible"
                                class="inline-flex items-center gap-1 text-sm font-normal text-muted-foreground"
                            >
                                <EyeOff class="size-3.5" aria-hidden="true" />
                                Only staff can see this
                            </span>
                        </p>
                        <p v-if="u.body" class="mt-1">{{ u.body }}</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ date(u.at, 'dateTime')
                            }}<template v-if="u.who">, {{ u.who }}</template>
                        </p>
                    </li>
                </ol>
                <p v-else class="text-muted-foreground">
                    Nothing yet. Notes and replies will build up here.
                </p>

                <form
                    class="mt-6 space-y-4 border-t border-border pt-5"
                    @submit.prevent="addNote"
                >
                    <ChoiceGroup
                        v-model="noteForm.type"
                        legend="What are you adding?"
                        :columns="3"
                        :options="[
                            { value: 'note', label: 'A note' },
                            { value: 'reply', label: 'A reply I sent' },
                            { value: 'tenant', label: 'What the tenant said' },
                        ]"
                    />
                    <FormTextarea
                        v-model="noteForm.body"
                        label="Write it here"
                        :rows="3"
                        :maxlength="5000"
                        :error="noteForm.errors.body"
                    />
                    <FormCheck
                        v-model="noteForm.visible_to_tenant"
                        label="Show this on the tenant's page"
                    />
                    <Button
                        type="submit"
                        class="min-h-11"
                        :disabled="noteForm.processing || !noteForm.body.trim()"
                        >Add to the history</Button
                    >
                </form>
            </Panel>

            <Panel title="Photos">
                <ul
                    v-if="photos.length"
                    class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4"
                >
                    <li v-for="photo in photos" :key="photo.id">
                        <a
                            :href="photo.src"
                            target="_blank"
                            rel="noopener"
                            class="block overflow-hidden rounded-lg"
                        >
                            <img
                                :src="photo.src"
                                :srcset="photo.srcset"
                                :sizes="photo.sizes"
                                :alt="photo.alt"
                                class="aspect-square w-full object-cover"
                                loading="lazy"
                            />
                        </a>
                    </li>
                </ul>
                <form class="space-y-3" @submit.prevent="uploadPhotos">
                    <PhotoPicker
                        v-model="photoForm.photos"
                        label="Add photos"
                        :max="8"
                        :error="photoError"
                    />
                    <Button
                        v-if="photoForm.photos.length"
                        type="submit"
                        class="min-h-11"
                        :disabled="photoForm.processing"
                    >
                        {{
                            photoForm.processing ? 'Uploading' : 'Upload photos'
                        }}
                    </Button>
                </form>
            </Panel>
        </div>

        <div class="space-y-6">
            <Panel title="Timings">
                <dl class="space-y-3">
                    <div>
                        <dt class="text-sm text-muted-foreground">Reported</dt>
                        <dd class="font-medium">
                            {{ date(issue.reportedAt, 'dateTime') }}
                        </dd>
                    </div>
                    <div v-if="issue.acknowledgedAt">
                        <dt class="text-sm text-muted-foreground">
                            First reply
                        </dt>
                        <dd class="font-medium">
                            {{ date(issue.acknowledgedAt, 'dateTime') }}
                        </dd>
                    </div>
                    <div v-else-if="issue.respondBy && issue.open">
                        <dt class="text-sm text-muted-foreground">Reply by</dt>
                        <dd
                            class="font-medium"
                            :class="issue.overdue ? 'text-bad' : ''"
                        >
                            {{ date(issue.respondBy, 'dateTime')
                            }}<template v-if="issue.overdue"
                                >: overdue</template
                            >
                        </dd>
                    </div>
                    <div v-if="issue.scheduledFor">
                        <dt class="text-sm text-muted-foreground">
                            Booked in for
                        </dt>
                        <dd class="font-medium">
                            {{ date(issue.scheduledFor, 'dateTime') }}
                        </dd>
                    </div>
                    <div v-if="issue.resolvedAt">
                        <dt class="text-sm text-muted-foreground">Fixed</dt>
                        <dd class="font-medium">
                            {{ date(issue.resolvedAt, 'dateTime') }}
                        </dd>
                    </div>
                </dl>
            </Panel>

            <Panel title="Who reported it">
                <template v-if="issue.tenant">
                    <Link
                        :href="issue.tenant.url"
                        class="text-lg font-semibold text-primary underline underline-offset-4"
                        >{{ issue.tenant.name }}</Link
                    >
                    <p v-if="issue.property" class="text-muted-foreground">
                        {{ issue.property
                        }}<template v-if="issue.room"
                            >, {{ issue.room }}</template
                        >
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <Button
                            v-if="telUrl(issue.tenant.phone)"
                            as-child
                            variant="outline"
                            size="sm"
                            class="min-h-10"
                        >
                            <a :href="telUrl(issue.tenant.phone) ?? undefined"
                                ><Phone /> Call {{ issue.tenant.firstName }}</a
                            >
                        </Button>
                        <Button
                            v-if="issue.tenant.portalUrl"
                            variant="outline"
                            size="sm"
                            class="min-h-10"
                            @click="
                                copyText(
                                    issue.tenant.portalUrl,
                                    'Their private link is copied. Paste it into a text so they can follow the repair.',
                                )
                            "
                        >
                            <Copy /> Copy their private link
                        </Button>
                    </div>
                </template>
                <template
                    v-else-if="issue.reporter.name || issue.reporter.phone"
                >
                    <p class="font-semibold">
                        {{ issue.reporter.name ?? 'Unknown' }}
                    </p>
                    <a
                        v-if="telUrl(issue.reporter.phone)"
                        :href="telUrl(issue.reporter.phone) ?? undefined"
                        class="text-primary underline underline-offset-4"
                        >{{ issue.reporter.phone }}</a
                    >
                </template>
                <p v-else class="text-muted-foreground">Not recorded.</p>
            </Panel>

            <Panel v-if="isRepair" title="Getting it fixed">
                <form class="space-y-4" @submit.prevent="saveFix">
                    <FormSelect
                        v-model="fixForm.contact_id"
                        label="Who is fixing it?"
                        :options="
                            contacts.map((c) => ({
                                value: c.id,
                                label: c.trade
                                    ? `${c.name} (${c.trade})`
                                    : c.name,
                            }))
                        "
                        placeholder="Not decided yet"
                        :error="fixForm.errors.contact_id"
                    />
                    <p v-if="issue.contact?.phone" class="-mt-2 text-sm">
                        <a
                            :href="telUrl(issue.contact.phone) ?? undefined"
                            class="text-primary underline underline-offset-4"
                            >Call {{ issue.contact.name }}</a
                        >
                    </p>
                    <FormText
                        v-model="fixForm.scheduled_for"
                        label="Booked in for"
                        type="datetime-local"
                        :error="fixForm.errors.scheduled_for"
                    />
                    <FormSelect
                        v-model="fixForm.assigned_to"
                        label="Who's looking after it?"
                        :options="
                            users.map((u) => ({ value: u.id, label: u.name }))
                        "
                        placeholder="Nobody yet"
                        :error="fixForm.errors.assigned_to"
                    />
                    <FormMoney
                        v-model="fixForm.cost_estimate"
                        label="Quote"
                        optional
                        :error="fixForm.errors.cost_estimate"
                    />
                    <FormMoney
                        v-model="fixForm.cost_final"
                        label="Final cost"
                        optional
                        :error="fixForm.errors.cost_final"
                    />
                    <Button
                        type="submit"
                        class="min-h-11 w-full"
                        :disabled="fixForm.processing || !fixForm.isDirty"
                        >Save</Button
                    >
                </form>
            </Panel>

            <Panel title="Details">
                <template #actions>
                    <Button
                        variant="ghost"
                        size="sm"
                        class="min-h-9"
                        :aria-expanded="editing"
                        @click="editing = !editing"
                    >
                        {{ editing ? 'Cancel' : 'Change' }}
                    </Button>
                </template>
                <dl v-if="!editing" class="space-y-3">
                    <div>
                        <dt class="text-sm text-muted-foreground">Home</dt>
                        <dd class="font-medium">
                            {{ issue.property ?? 'Not set'
                            }}<template v-if="issue.room"
                                >, {{ issue.room }}</template
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">About</dt>
                        <dd class="font-medium">{{ issue.categoryLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">Urgency</dt>
                        <dd class="font-medium">
                            {{
                                options.priorities.find(
                                    (p) => p.value === issue.priority,
                                )?.hint ?? issue.priorityLabel
                            }}
                        </dd>
                    </div>
                </dl>
                <form v-else class="space-y-4" @submit.prevent="saveDetails">
                    <FormText
                        v-model="detailForm.title"
                        label="Short title"
                        :maxlength="200"
                        :error="detailForm.errors.title"
                    />
                    <FormSelect
                        v-model="detailForm.category"
                        label="About"
                        :options="categories"
                        :error="detailForm.errors.category"
                    />
                    <FormSelect
                        v-model="detailForm.priority"
                        label="Urgency"
                        :options="options.priorities"
                        :error="detailForm.errors.priority"
                    />
                    <FormSelect
                        v-model="detailForm.tenancy_id"
                        label="Tenant"
                        :options="
                            tenancies.map((t) => ({
                                value: t.id,
                                label: t.label,
                            }))
                        "
                        placeholder="No tenant"
                    />
                    <FormSelect
                        v-model="detailForm.property_id"
                        label="Home"
                        :options="
                            homes.map((h) => ({ value: h.id, label: h.name }))
                        "
                        placeholder="No home"
                    />
                    <FormSelect
                        v-if="rooms.length"
                        v-model="detailForm.room_id"
                        label="Room"
                        :options="
                            rooms.map((r) => ({ value: r.id, label: r.name }))
                        "
                        placeholder="Whole home or shared areas"
                    />
                    <FormText
                        v-model="detailForm.location"
                        label="Where in the home"
                        optional
                        :maxlength="120"
                    />
                    <FormTextarea
                        v-model="detailForm.access_notes"
                        label="Getting in"
                        optional
                        :rows="2"
                        :maxlength="2000"
                    />
                    <FormTextarea
                        v-model="detailForm.description"
                        label="Description"
                        :rows="5"
                        :maxlength="10000"
                        :error="detailForm.errors.description"
                    />
                    <Button
                        type="submit"
                        class="min-h-11 w-full"
                        :disabled="detailForm.processing"
                        >Save changes</Button
                    >
                </form>
            </Panel>

            <Panel v-if="messages.length || expenses.length" title="Linked">
                <ul class="space-y-3">
                    <li v-for="m in messages" :key="`m${m.id}`">
                        <Link
                            :href="m.url"
                            class="text-primary underline underline-offset-4"
                            >Message from {{ m.from ?? 'the tenant' }}</Link
                        >
                        <span class="block text-sm text-muted-foreground">{{
                            date(m.at, 'dateTime')
                        }}</span>
                    </li>
                    <li v-for="e in expenses" :key="`e${e.id}`">
                        <span class="font-medium">{{ e.description }}</span>,
                        {{ e.amount }}
                        <span class="block text-sm text-muted-foreground">{{
                            e.paid ? 'Paid' : 'Not paid yet'
                        }}</span>
                    </li>
                </ul>
            </Panel>

            <ConfirmButton
                :href="destroy.url(id)"
                method="delete"
                :title="`Delete ${issue.reference}?`"
                description="The history and photos go too. To keep a record, close it instead."
                confirm-label="Delete it"
                variant="ghost"
                danger
                label="Delete this record"
            />
        </div>
    </div>
</template>
