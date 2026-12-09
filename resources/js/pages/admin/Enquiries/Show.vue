<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    CalendarDays,
    Copy,
    Store,
    Mail,
    MessageCircle,
    MessageSquareText,
    Phone,
    UserPlus,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import ViewingDialog from '@/components/admin/ViewingDialog.vue';
import Prose from '@/components/Prose.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';
import { Button } from '@/components/ui/button';
import { copyText } from '@/lib/clipboard';
import { mailUrl, smsUrl, telUrl, whatsappMessageUrl } from '@/lib/contact';
import { date, relative } from '@/lib/format';
import { toneFor } from '@/lib/ui';
import { create as createBooking } from '@/routes/admin/bookings';
import { destroy, index, update } from '@/routes/admin/enquiries';
import { create as createTenant } from '@/routes/admin/tenants';
import type { HomeOption, Option } from '@/types';

const props = defineProps<{
    enquiry: {
        id: number;
        type: 'rent' | 'viewing' | 'short_stay' | 'general' | 'landlord';
        typeLabel: string;
        name: string;
        email: string | null;
        phone: string | null;
        status: string;
        statusLabel: string;
        property: string | null;
        room: string | null;
        createdAt: string;
        message: string | null;
        notes: string | null;
        moveInOn: string | null;
        preferredTimes: string[];
        checkIn: string | null;
        checkOut: string | null;
        guests: number | null;
        answers: { label: string; value: string }[];
        propertyId: number | null;
        roomId: number | null;
        rent: string | null;
    };
    viewings: { id: number; startsAt: string; status: string }[];
    agentGuideUrl: string | null;
    replies: { label: string; text: string }[];
    homes: HomeOption[];
    options: { statuses: Option[] };
}>();

const e = props.enquiry;
const place = computed(() =>
    e.room ? `${e.room} at ${e.property}` : e.property,
);
const firstName = e.name.split(' ')[0];

const reply = ref('');
const subject = computed(() => {
    if (e.type === 'landlord') {
        return 'Letting and looking after your home';
    }

    return place.value ? `Your enquiry about ${place.value}` : 'Your enquiry';
});
const sendLinks = computed(() =>
    [
        {
            key: 'email',
            label: 'Send by email',
            icon: Mail,
            href: mailUrl(e.email, subject.value, reply.value),
        },
        {
            key: 'text',
            label: 'Send by text',
            icon: MessageSquareText,
            href: smsUrl(e.phone, reply.value),
        },
        {
            key: 'whatsapp',
            label: 'Send by WhatsApp',
            icon: MessageCircle,
            href: whatsappMessageUrl(e.phone, reply.value),
        },
    ].filter((link) => link.href),
);

const notes = useForm({ notes: e.notes ?? '' });

function saveStatus(status: string | number | null | undefined): void {
    if (status) {
        router.put(update.url(e.id), { status }, { preserveScroll: true });
    }
}

function saveNotes(): void {
    notes
        .transform((data) => ({ notes: data.notes.trim() || null }))
        .put(update.url(e.id), { preserveScroll: true });
}

/* After sending a reply, move a new enquiry on to "replied". */
function sent(): void {
    if (e.status === 'new') {
        router.put(
            update.url(e.id),
            { status: 'replied' },
            { preserveScroll: true },
        );
    }
}

const viewingState: Record<string, string> = {
    booked: 'Booked',
    done: 'Done',
    no_show: "Didn't come",
    cancelled: 'Cancelled',
};
</script>

<template>
    <PageHeader
        :title="enquiry.name"
        :description="`${enquiry.typeLabel}, ${relative(enquiry.createdAt)}`"
        :back="{ href: index.url(), label: 'Enquiries' }"
    >
        <template #meta>
            <StatusBadge
                :label="enquiry.statusLabel"
                :tone="toneFor(enquiry.status)"
            />
        </template>
        <template #actions>
            <ViewingDialog
                v-if="enquiry.type === 'rent' || enquiry.type === 'viewing'"
                :homes="homes"
                :enquiry="{
                    id: enquiry.id,
                    name: enquiry.name,
                    email: enquiry.email,
                    phone: enquiry.phone,
                    propertyId: enquiry.propertyId,
                    roomId: enquiry.roomId,
                }"
                variant="outline"
            />
            <Button
                v-if="enquiry.type === 'rent' || enquiry.type === 'viewing'"
                as-child
                class="min-h-10"
            >
                <Link
                    :href="createTenant.url({ query: { enquiry: enquiry.id } })"
                    ><UserPlus /> Make them a tenant</Link
                >
            </Button>
            <Button
                v-if="enquiry.type === 'short_stay'"
                as-child
                class="min-h-10"
            >
                <Link
                    :href="
                        createBooking.url({ query: { enquiry: enquiry.id } })
                    "
                    ><CalendarDays /> Add as a booking</Link
                >
            </Button>
        </template>
    </PageHeader>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <Panel title="What they asked">
                <template #actions>
                    <ReadAloudButton
                        v-if="enquiry.message"
                        :text="enquiry.message"
                    />
                </template>
                <dl class="mb-4 grid gap-3 sm:grid-cols-2">
                    <div v-for="answer in enquiry.answers" :key="answer.label">
                        <dt class="text-sm text-muted-foreground">
                            {{ answer.label }}
                        </dt>
                        <dd class="font-medium">{{ answer.value }}</dd>
                    </div>
                    <div v-if="place">
                        <dt class="text-sm text-muted-foreground">About</dt>
                        <dd class="font-medium">
                            {{ place
                            }}<template v-if="enquiry.rent"
                                >, {{ enquiry.rent }} a month</template
                            >
                        </dd>
                    </div>
                    <div v-if="enquiry.moveInOn">
                        <dt class="text-sm text-muted-foreground">
                            Would like to move in
                        </dt>
                        <dd class="font-medium">
                            {{ date(enquiry.moveInOn, 'long') }}
                        </dd>
                    </div>
                    <div v-if="enquiry.checkIn">
                        <dt class="text-sm text-muted-foreground">Dates</dt>
                        <dd class="font-medium">
                            {{ date(enquiry.checkIn, 'weekday') }} to
                            {{ date(enquiry.checkOut, 'weekday') }}
                        </dd>
                    </div>
                    <div v-if="enquiry.guests">
                        <dt class="text-sm text-muted-foreground">Guests</dt>
                        <dd class="font-medium">{{ enquiry.guests }}</dd>
                    </div>
                    <div
                        v-if="enquiry.preferredTimes.length"
                        class="sm:col-span-2"
                    >
                        <dt class="text-sm text-muted-foreground">
                            Good times for a viewing
                        </dt>
                        <dd class="font-medium">
                            {{ enquiry.preferredTimes.join(', ') }}
                        </dd>
                    </div>
                </dl>
                <Prose
                    v-if="enquiry.message"
                    :text="enquiry.message"
                    size="lg"
                />
                <p v-else class="text-muted-foreground">
                    They didn't write a message.
                </p>
            </Panel>

            <Panel
                title="Reply"
                :description="`Pick a ready-made reply to start from, change it if you like, then send it from your phone or email.`"
            >
                <div class="grid gap-3 sm:grid-cols-2">
                    <button
                        v-for="r in replies"
                        :key="r.label"
                        type="button"
                        class="rounded-xl border border-border p-4 text-left transition-colors hover:border-tyrian-400 focus-visible:ring-[3px] focus-visible:ring-ring/40 focus-visible:outline-none"
                        :aria-pressed="reply === r.text"
                        :class="
                            reply === r.text
                                ? 'border-tyrian-500 bg-tyrian-50 dark:bg-tyrian-950'
                                : ''
                        "
                        @click="reply = r.text"
                    >
                        <span class="block font-semibold">{{ r.label }}</span>
                        <span
                            class="mt-1 line-clamp-2 block text-sm text-muted-foreground"
                            >{{ r.text.split('\n\n')[1] }}</span
                        >
                    </button>
                </div>
                <div class="mt-5">
                    <FormTextarea
                        v-model="reply"
                        :label="`Your reply to ${firstName}`"
                        :rows="8"
                    />
                </div>
                <div v-if="reply.trim()" class="mt-4 flex flex-wrap gap-2">
                    <Button
                        v-for="link in sendLinks"
                        :key="link.key"
                        as-child
                        variant="outline"
                        class="min-h-11"
                    >
                        <a
                            :href="link.href ?? undefined"
                            :target="
                                link.key === 'whatsapp' ? '_blank' : undefined
                            "
                            rel="noopener"
                            @click="sent"
                        >
                            <component :is="link.icon" /> {{ link.label }}
                        </a>
                    </Button>
                    <Button
                        variant="outline"
                        class="min-h-11"
                        @click="copyText(reply, 'Reply copied.')"
                        ><Copy /> Copy</Button
                    >
                </div>
            </Panel>
        </div>

        <div class="space-y-6">
            <Panel
                v-if="agentGuideUrl"
                title="Before you take on a home"
                description="A landlord would like you to let or look after their home. The agent guide lists what the law asks of you first."
            >
                <Button as-child variant="outline" class="min-h-10">
                    <Link :href="agentGuideUrl"
                        ><Store /> Open the checklist</Link
                    >
                </Button>
            </Panel>

            <Panel title="Contact">
                <dl class="space-y-3">
                    <div v-if="enquiry.phone">
                        <dt class="text-sm text-muted-foreground">Phone</dt>
                        <dd class="font-medium">{{ enquiry.phone }}</dd>
                    </div>
                    <div v-if="enquiry.email">
                        <dt class="text-sm text-muted-foreground">Email</dt>
                        <dd class="font-medium break-all">
                            {{ enquiry.email }}
                        </dd>
                    </div>
                </dl>
                <div class="mt-4 flex flex-wrap gap-2">
                    <Button
                        v-if="telUrl(enquiry.phone)"
                        as-child
                        variant="outline"
                        size="sm"
                        class="min-h-10"
                    >
                        <a :href="telUrl(enquiry.phone) ?? undefined"
                            ><Phone /> Call</a
                        >
                    </Button>
                </div>
            </Panel>

            <Panel title="Where it's up to">
                <FormSelect
                    :model-value="enquiry.status"
                    label="Status"
                    sr-label
                    :options="options.statuses"
                    @update:model-value="saveStatus"
                />
                <ul v-if="viewings.length" class="mt-4 space-y-2">
                    <li
                        v-for="v in viewings"
                        :key="v.id"
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <span>Viewing {{ date(v.startsAt, 'dateTime') }}</span>
                        <StatusBadge
                            :label="viewingState[v.status] ?? v.status"
                            :tone="toneFor(v.status)"
                        />
                    </li>
                </ul>
            </Panel>

            <Panel
                title="Notes"
                description="Only for you. They're not sent to the person."
            >
                <form class="space-y-3" @submit.prevent="saveNotes">
                    <FormTextarea
                        v-model="notes.notes"
                        label="Notes"
                        sr-label
                        :rows="4"
                        :maxlength="5000"
                        :error="notes.errors.notes"
                    />
                    <Button
                        type="submit"
                        variant="outline"
                        class="min-h-10"
                        :disabled="
                            notes.processing ||
                            notes.notes === (enquiry.notes ?? '')
                        "
                        >Save notes</Button
                    >
                </form>
            </Panel>

            <ConfirmButton
                :href="destroy.url(enquiry.id)"
                method="delete"
                :title="`Delete ${enquiry.name}'s enquiry?`"
                description="Their details and message are deleted. To keep a record, set it to Closed instead."
                confirm-label="Delete"
                variant="ghost"
                danger
                label="Delete this enquiry"
            />
        </div>
    </div>
</template>
