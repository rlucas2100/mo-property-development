<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Archive,
    CircleCheck,
    Copy,
    Info,
    Mail,
    MessageCircle,
    MessageSquareText,
    Phone,
    RefreshCw,
    RotateCcw,
    Sparkles,
    Wrench,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, nextTick, ref, watch } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import Prose from '@/components/Prose.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';
import { Button } from '@/components/ui/button';
import { copyText } from '@/lib/clipboard';
import { mailUrl, smsUrl, telUrl, whatsappMessageUrl } from '@/lib/contact';
import { count, date, relative } from '@/lib/format';
import { guide } from '@/routes/admin';
import {
    destroy,
    index,
    issue as makeIssue,
    summarise,
    update,
} from '@/routes/admin/messages';
import type {
    HintedOption,
    HomeOption,
    MessageRow,
    Option,
    Signals,
    Summary,
    TenantOption,
} from '@/types';
import { HAZARD_LABELS } from '@/types';

const props = defineProps<{
    message: MessageRow & {
        body: string;
        summary: Summary | null;
        signals: Signals | null;
        reply: string | null;
        tenantId: number | null;
        propertyId: number | null;
        fromContact: string | null;
        createdBy: string | null;
    };
    tenant: {
        id: number;
        name: string;
        firstName: string;
        phone: string | null;
        email: string | null;
        place: string | null;
        tenancyId: number | null;
        portalUrl: string | null;
        url: string;
    } | null;
    related: MessageRow[];
    tenants: TenantOption[];
    homes: HomeOption[];
    options: {
        topics: Option[];
        repairCategories: Option[];
        complaintCategories: Option[];
        priorities: HintedOption[];
    };
}>();

const id = computed(() => props.message.id);
const summary = computed(() => props.message.summary);
const signals = computed<Signals>(() => props.message.signals ?? {});
const dangers = computed(() =>
    (signals.value.hazards ?? []).filter((h) => h !== 'vulnerable'),
);
const vulnerable = computed(() =>
    (signals.value.hazards ?? []).includes('vulnerable'),
);

function save(data: Record<string, string | number | null | undefined>): void {
    router.put(update.url(id.value), data, { preserveScroll: true });
}

/* The short version, read aloud in one go. */
const spoken = computed(() =>
    [
        summary.value?.ask ? `They are asking: ${summary.value.ask}` : '',
        ...(summary.value?.points ?? []),
    ]
        .filter(Boolean)
        .join('. '),
);

const toneNotes: Record<string, string> = {
    upset: 'They sound upset. A calm, quick reply helps.',
    worried: 'They sound worried. Let them know what happens next.',
};
const toneNote = computed(
    () => toneNotes[signals.value.tone ?? 'calm'] ?? null,
);

/* Replying: choose a ready-made reply, change it, then send it from your phone or email. */
const replyForm = useForm({ reply: props.message.reply ?? '' });
const replyBox = ref<HTMLElement | null>(null);

function useReply(text: string): void {
    replyForm.reply = text;
    void nextTick(() => replyBox.value?.querySelector('textarea')?.focus());
}

function saveReply(): void {
    replyForm.put(update.url(id.value), { preserveScroll: true });
}

const phone = computed(
    () =>
        props.tenant?.phone ??
        (/^[\d+\s()-]{7,}$/.test(props.message.fromContact ?? '')
            ? props.message.fromContact
            : null),
);
const email = computed(
    () =>
        props.tenant?.email ??
        (props.message.fromContact?.includes('@')
            ? props.message.fromContact
            : null),
);
const sendLinks = computed(() => {
    const text = replyForm.reply.trim();
    const links: {
        key: string;
        label: string;
        icon: Component;
        href: string | null;
    }[] = [
        {
            key: 'sms',
            label: 'Send as a text',
            icon: MessageSquareText,
            href: smsUrl(phone.value, text),
        },
        {
            key: 'whatsapp',
            label: 'Send on WhatsApp',
            icon: MessageCircle,
            href: whatsappMessageUrl(phone.value, text),
        },
        {
            key: 'email',
            label: 'Send by email',
            icon: Mail,
            href: mailUrl(email.value, 'Your message', text),
        },
    ];

    return links
        .filter((link) => link.href)
        .sort(
            (a, b) =>
                Number(b.key === props.message.channel) -
                Number(a.key === props.message.channel),
        );
});

/* Turning it into a repair or complaint, with the form filled in from the message. */
const looksLikeComplaint =
    (signals.value.topics ?? []).includes('complaint') &&
    !signals.value.category;
const issueForm = useForm({
    kind: (looksLikeComplaint ? 'complaint' : 'repair') as
        | 'repair'
        | 'complaint',
    category:
        (looksLikeComplaint
            ? signals.value.complaint_category
            : signals.value.category) ?? null,
    title: (summary.value?.ask ?? summary.value?.points?.[0] ?? '')
        .replace(/[.?!]$/, '')
        .slice(0, 200),
    priority: signals.value.priority ?? 'routine',
});
const categories = computed(() =>
    issueForm.kind === 'complaint'
        ? props.options.complaintCategories
        : props.options.repairCategories,
);
watch(
    () => issueForm.kind,
    () => (issueForm.category = null),
);

const tenantOptions = computed(() =>
    props.tenants.map((t) => ({
        value: t.id,
        label: t.place ? `${t.name} (${t.place})` : t.name,
    })),
);
const homeOptions = computed(() =>
    props.homes.map((h) => ({ value: h.id, label: h.name })),
);

function linkTenant(value: number | string | null | undefined): void {
    const tenant = props.tenants.find((t) => t.id === value);
    save({
        tenant_id: value ?? null,
        property_id: tenant?.propertyId ?? props.message.propertyId,
    });
}
</script>

<template>
    <PageHeader
        :title="`Message from ${message.from}`"
        :description="`${message.channelLabel}, ${date(message.receivedAt, 'dateTime')}`"
        :back="{ href: index.url(), label: 'Messages' }"
    >
        <template #meta>
            <StatusBadge
                v-if="message.urgency === 'high'"
                label="Urgent"
                tone="bad"
            />
            <StatusBadge
                v-if="message.status === 'done'"
                label="Dealt with"
                tone="good"
            />
            <StatusBadge
                v-if="message.status === 'archived'"
                label="Put away"
                tone="neutral"
            />
        </template>
        <template #actions>
            <Button
                v-if="message.status === 'new'"
                class="min-h-11"
                @click="save({ status: 'done' })"
            >
                <CircleCheck /> Mark as dealt with
            </Button>
            <Button
                v-else
                variant="outline"
                class="min-h-11"
                @click="save({ status: 'new' })"
            >
                <RotateCcw /> Back on the to-do list
            </Button>
            <Button
                v-if="message.status !== 'archived'"
                variant="outline"
                class="min-h-11"
                @click="save({ status: 'archived' })"
            >
                <Archive /> Put away
            </Button>
        </template>
    </PageHeader>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div
                v-if="dangers.length"
                class="rounded-xl border-2 border-bad/40 bg-bad-soft p-5"
                role="alert"
            >
                <p
                    class="flex items-center gap-2 text-lg font-semibold text-bad"
                >
                    <AlertTriangle class="size-6 shrink-0" aria-hidden="true" />
                    This could be a safety problem
                </p>
                <p class="mt-2">
                    The message mentions:
                    <strong>{{
                        dangers.map((h) => HAZARD_LABELS[h] ?? h).join(', ')
                    }}</strong
                    >. Reply with the safety advice first, then arrange a
                    repair. Emergencies must be made safe within 24 hours.
                </p>
            </div>
            <p
                v-if="vulnerable"
                class="flex gap-3 rounded-xl border border-warn/30 bg-warn-soft px-5 py-4 text-warn"
                role="note"
            >
                <Info class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                They mention a child, a pregnancy, an illness or a disability.
                Problems like cold or damp may need a faster repair.
            </p>

            <Panel title="The short version">
                <template #actions>
                    <ReadAloudButton :text="spoken" />
                </template>

                <div v-if="summary" class="space-y-5">
                    <div
                        v-if="summary.ask"
                        class="rounded-xl bg-tyrian-50 p-5 dark:bg-tyrian-900/60"
                    >
                        <p class="text-sm font-medium text-muted-foreground">
                            What they're asking
                        </p>
                        <p class="mt-1 text-xl leading-relaxed font-medium">
                            {{ summary.ask }}
                        </p>
                    </div>
                    <ul
                        v-if="summary.points.length"
                        class="space-y-3 text-lg leading-relaxed"
                    >
                        <li
                            v-for="(point, i) in summary.points"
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

                    <dl
                        v-if="signals.money?.length || signals.dates?.length"
                        class="flex flex-wrap gap-x-8 gap-y-3"
                    >
                        <div v-if="signals.money?.length">
                            <dt class="text-sm text-muted-foreground">
                                Money mentioned
                            </dt>
                            <dd class="font-semibold">
                                {{
                                    signals.money.map((m) => m.label).join(', ')
                                }}
                            </dd>
                        </div>
                        <div v-if="signals.dates?.length">
                            <dt class="text-sm text-muted-foreground">
                                Days and dates mentioned
                            </dt>
                            <dd class="font-semibold">
                                {{ signals.dates.join(', ') }}
                            </dd>
                        </div>
                    </dl>

                    <p v-if="toneNote" class="text-warn">{{ toneNote }}</p>
                </div>
                <p v-else class="text-muted-foreground">
                    No short version yet.
                </p>

                <template #footer>
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground"
                    >
                        <p class="flex items-center gap-1.5">
                            <Sparkles
                                v-if="summary?.source === 'claude'"
                                class="size-4"
                                aria-hidden="true"
                            />
                            <template v-if="summary?.already_short"
                                >Already short, so nothing was cut.</template
                            >
                            <template v-else-if="summary">
                                {{ count(message.words) }} words cut to
                                {{ count(summary.short_words) }}.
                                {{
                                    summary.source === 'claude'
                                        ? 'Made with Claude.'
                                        : 'Made on this website.'
                                }}
                            </template>
                        </p>
                        <Button
                            variant="ghost"
                            size="sm"
                            class="min-h-9"
                            @click="
                                router.post(
                                    summarise.url(id),
                                    {},
                                    { preserveScroll: true },
                                )
                            "
                        >
                            <RefreshCw /> Make it again
                        </Button>
                    </div>
                </template>
            </Panel>

            <Panel v-if="signals.hints?.length" title="Good to know">
                <ul class="space-y-3">
                    <li
                        v-for="hint in signals.hints"
                        :key="hint.key"
                        class="flex gap-3"
                    >
                        <Info
                            class="mt-0.5 size-5 shrink-0 text-gold-700 dark:text-gold-400"
                            aria-hidden="true"
                        />
                        <span>{{ hint.text }}</span>
                    </li>
                </ul>
                <template #footer>
                    <p class="text-sm text-muted-foreground">
                        A guide, not legal advice. More in the
                        <Link
                            :href="guide.url()"
                            class="font-medium text-primary underline underline-offset-4"
                            >landlord guide</Link
                        >.
                    </p>
                </template>
            </Panel>

            <Panel title="Reply">
                <div v-if="signals.replies?.length" class="space-y-3">
                    <p class="text-muted-foreground">
                        Pick a ready-made reply, then change anything you like.
                    </p>
                    <ul class="grid gap-3 sm:grid-cols-2">
                        <li
                            v-for="(option, i) in signals.replies"
                            :key="i"
                            class="flex flex-col rounded-xl border border-border p-4"
                        >
                            <p class="font-semibold">{{ option.label }}</p>
                            <p
                                class="mt-1 line-clamp-4 flex-1 text-muted-foreground"
                            >
                                {{ option.text }}
                            </p>
                            <Button
                                variant="outline"
                                size="sm"
                                class="mt-3 min-h-10 self-start"
                                @click="useReply(option.text)"
                            >
                                Use this reply
                            </Button>
                        </li>
                    </ul>
                </div>

                <form
                    ref="replyBox"
                    class="mt-5 space-y-4"
                    @submit.prevent="saveReply"
                >
                    <FormTextarea
                        v-model="replyForm.reply"
                        label="Your reply"
                        hint="Saved here as a record. Send it from your phone or email with the buttons below."
                        :rows="6"
                        :maxlength="5000"
                        :error="replyForm.errors.reply"
                    />
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            class="min-h-11"
                            :disabled="
                                replyForm.processing || !replyForm.isDirty
                            "
                        >
                            {{
                                replyForm.recentlySuccessful
                                    ? 'Saved'
                                    : 'Save reply'
                            }}
                        </Button>
                        <template v-if="replyForm.reply.trim()">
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
                                        link.key === 'whatsapp'
                                            ? '_blank'
                                            : undefined
                                    "
                                    rel="noopener"
                                >
                                    <component :is="link.icon" />
                                    {{ link.label }}
                                </a>
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11"
                                @click="
                                    copyText(replyForm.reply, 'Reply copied.')
                                "
                            >
                                <Copy /> Copy
                            </Button>
                        </template>
                    </div>
                </form>
            </Panel>

            <details
                class="group rounded-xl border border-border bg-card"
                :open="summary?.already_short || !summary"
            >
                <summary
                    class="flex min-h-14 cursor-pointer items-center justify-between gap-3 px-5 font-semibold"
                >
                    <span
                        >The full message ({{
                            count(message.words)
                        }}
                        words)</span
                    >
                    <span
                        class="text-sm font-medium text-primary group-open:hidden"
                        >Show</span
                    >
                    <span
                        class="hidden text-sm font-medium text-primary group-open:inline"
                        >Hide</span
                    >
                </summary>
                <div class="space-y-4 border-t border-border px-5 py-5">
                    <ReadAloudButton
                        :text="message.body"
                        label="Read the full message"
                    />
                    <Prose :text="message.body" />
                    <p
                        v-if="message.createdBy"
                        class="text-sm text-muted-foreground"
                    >
                        Added by {{ message.createdBy }}.
                    </p>
                </div>
            </details>
        </div>

        <div class="space-y-6">
            <Panel title="Who it's from">
                <template v-if="tenant">
                    <Link
                        :href="tenant.url"
                        class="text-lg font-semibold text-primary underline underline-offset-4"
                        >{{ tenant.name }}</Link
                    >
                    <p v-if="tenant.place" class="text-muted-foreground">
                        {{ tenant.place }}
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <Button
                            v-if="telUrl(tenant.phone)"
                            as-child
                            variant="outline"
                            size="sm"
                            class="min-h-10"
                        >
                            <a :href="telUrl(tenant.phone) ?? undefined"
                                ><Phone /> Call {{ tenant.firstName }}</a
                            >
                        </Button>
                        <Button
                            v-if="tenant.email"
                            as-child
                            variant="outline"
                            size="sm"
                            class="min-h-10"
                        >
                            <a :href="mailUrl(tenant.email) ?? undefined"
                                ><Mail /> Email</a
                            >
                        </Button>
                    </div>
                </template>
                <template v-else>
                    <p class="font-semibold">{{ message.from }}</p>
                    <p v-if="message.fromContact" class="text-muted-foreground">
                        {{ message.fromContact }}
                    </p>
                </template>

                <div class="mt-5 space-y-4 border-t border-border pt-5">
                    <FormSelect
                        :model-value="message.tenantId"
                        label="Tenant"
                        :options="tenantOptions"
                        placeholder="Not linked to a tenant"
                        @update:model-value="linkTenant"
                    />
                    <FormSelect
                        :model-value="message.propertyId"
                        label="Home"
                        :options="homeOptions"
                        placeholder="Not about a home"
                        @update:model-value="
                            (value) => save({ property_id: value ?? null })
                        "
                    />
                </div>
            </Panel>

            <Panel title="Repair or complaint">
                <div v-if="message.issue" class="flex items-start gap-3">
                    <Wrench
                        class="mt-0.5 size-5 text-gold-700 dark:text-gold-400"
                        aria-hidden="true"
                    />
                    <p>
                        Made into
                        <Link
                            :href="message.issue.url"
                            class="font-semibold text-primary underline underline-offset-4"
                            >{{ message.issue.reference }}</Link
                        >. Updates and the repair itself are tracked there.
                    </p>
                </div>
                <form
                    v-else
                    class="space-y-4"
                    @submit.prevent="issueForm.post(makeIssue.url(id))"
                >
                    <p class="text-muted-foreground">
                        Turn this message into a record you can track. The
                        details are filled in for you.
                    </p>
                    <ChoiceGroup
                        v-model="issueForm.kind"
                        legend="What is it?"
                        :options="[
                            { value: 'repair', label: 'A repair' },
                            { value: 'complaint', label: 'A complaint' },
                        ]"
                    />
                    <FormSelect
                        v-model="issueForm.category"
                        label="What is it about?"
                        :options="categories"
                        placeholder="Choose one"
                        :error="issueForm.errors.category"
                    />
                    <FormText
                        v-model="issueForm.title"
                        label="Short title"
                        :maxlength="200"
                        :error="issueForm.errors.title"
                    />
                    <ChoiceGroup
                        v-model="issueForm.priority"
                        legend="How urgent?"
                        :options="options.priorities"
                    />
                    <p
                        v-if="issueForm.errors.priority"
                        class="text-sm font-medium text-destructive"
                    >
                        {{ issueForm.errors.priority }}
                    </p>
                    <Button
                        type="submit"
                        class="min-h-11 w-full"
                        :disabled="issueForm.processing"
                    >
                        Make
                        {{
                            issueForm.kind === 'complaint'
                                ? 'a complaint'
                                : 'a repair'
                        }}
                    </Button>
                </form>
            </Panel>

            <Panel title="Sort it">
                <div class="space-y-4">
                    <FormSelect
                        :model-value="message.topic"
                        label="Topic"
                        :options="options.topics"
                        placeholder="No topic"
                        @update:model-value="
                            (value) => save({ topic: value ?? null })
                        "
                    />
                    <FormSelect
                        :model-value="message.urgency"
                        label="How soon to reply"
                        :options="[
                            { value: 'high', label: 'Urgent: today' },
                            {
                                value: 'normal',
                                label: 'Normal: within a day or two',
                            },
                            { value: 'low', label: 'No rush' },
                        ]"
                        @update:model-value="
                            (value) => save({ urgency: value ?? 'normal' })
                        "
                    />
                </div>
            </Panel>

            <Panel
                v-if="related.length"
                :title="`Other messages from ${tenant?.firstName ?? message.from}`"
            >
                <ul class="divide-y divide-border">
                    <li v-for="item in related" :key="item.id">
                        <Link
                            :href="item.url"
                            class="block py-3 hover:text-primary"
                        >
                            <span class="block">{{ item.short }}</span>
                            <span class="text-sm text-muted-foreground">{{
                                relative(item.receivedAt)
                            }}</span>
                        </Link>
                    </li>
                </ul>
            </Panel>

            <ConfirmButton
                :href="destroy.url(id)"
                method="delete"
                title="Delete this message?"
                description="It can't be brought back. If it's dealt with, you can put it away instead."
                confirm-label="Delete message"
                variant="ghost"
                danger
                label="Delete this message"
            />
        </div>
    </div>
</template>
