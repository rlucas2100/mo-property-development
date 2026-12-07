<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { BellRing, MessageSquareText, Send, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormText from '@/components/admin/form/FormText.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { date } from '@/lib/format';
import {
    code as sendCode,
    confirm,
    forget,
    test,
    update,
} from '@/routes/alerts';

type Kind = { value: string; label: string; hint: string; allowed: boolean };
type RecentText = {
    id: number;
    to: string;
    kind: string;
    body: string;
    status: string;
    error: string | null;
    at: string;
    sendAfter: string | null;
};

const props = defineProps<{
    settings: {
        texts: boolean;
        kinds: Record<string, boolean>;
        quiet_from: string;
        quiet_to: string;
        urgent_at_night: boolean;
        verified: string | null;
    };
    phone: string | null;
    confirmed: boolean;
    codeSentTo: string | null;
    kinds: Kind[];
    service: {
        ready: boolean;
        switchedOn: boolean;
        testing: boolean;
        settingsUrl: string | null;
    };
    recent: RecentText[];
}>();

const numberForm = useForm({ phone: props.phone ?? '' });
const codeForm = useForm({ code: '' });
const testForm = useForm({});
const form = useForm({
    texts: props.settings.texts,
    kinds: { ...props.settings.kinds },
    quiet_from: props.settings.quiet_from,
    quiet_to: props.settings.quiet_to,
    urgent_at_night: props.settings.urgent_at_night,
});

const statusLabels: Record<string, string> = {
    sent: 'Sent',
    waiting: 'Waiting',
    sending: 'Sending',
    failed: 'Not sent',
    combined: 'Added to a summary',
    skipped: 'Skipped',
};

const serviceNote = computed(() => {
    if (!props.service.ready) {
        return props.service.settingsUrl
            ? 'Texts are not set up yet. Add the text message service details in Settings first.'
            : 'Texts are not set up yet. Ask the owner to set them up.';
    }

    if (!props.service.switchedOn) {
        return 'Texts are switched off for everyone in Settings at the moment.';
    }

    return props.service.testing
        ? 'Test mode: texts are written to the log file instead of being sent to phones.'
        : null;
});

function requestCode(): void {
    numberForm.post(sendCode.url(), { preserveScroll: true });
}

function confirmCode(): void {
    codeForm.post(confirm.url(), {
        preserveScroll: true,
        onSuccess: () => codeForm.reset(),
    });
}

function save(): void {
    form.put(update.url(), { preserveScroll: true });
}
</script>

<template>
    <Head title="Text alerts" />

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Text alerts"
            description="Get a short text when something needs you, like an emergency repair or a new enquiry. Texts say a first name, which home and a few words about it, never a full message or anyone's contact details."
        />

        <p
            v-if="serviceNote"
            role="status"
            class="rounded-xl border border-warn/30 bg-warn-soft px-4 py-3 text-warn"
        >
            {{ serviceNote }}
            <Link
                v-if="!service.ready && service.settingsUrl"
                :href="service.settingsUrl"
                class="font-semibold underline underline-offset-4"
                >Open Settings</Link
            >
        </p>

        <!-- Step 1 and 2: confirm the number -->
        <div class="rounded-2xl border border-border bg-card p-5 sm:p-6">
            <h3 class="flex items-center gap-2 text-lg font-semibold">
                <ShieldCheck
                    class="size-5 text-tyrian-600"
                    aria-hidden="true"
                />
                Your mobile number
            </h3>

            <template v-if="confirmed">
                <p class="mt-3 flex flex-wrap items-center gap-3">
                    <span class="tabular text-xl font-semibold">{{
                        phone
                    }}</span>
                    <StatusBadge label="Confirmed" tone="good" />
                </p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <Button
                        variant="outline"
                        class="min-h-11"
                        :disabled="testForm.processing || !service.ready"
                        @click="
                            testForm.post(test.url(), { preserveScroll: true })
                        "
                    >
                        <Send /> Send me a test text
                    </Button>
                    <ConfirmButton
                        :href="forget.url()"
                        title="Stop texts to this number?"
                        description="You won't get any text alerts until you confirm a number again."
                        confirm-label="Yes, stop texts"
                        cancel-label="Keep them"
                        label="Stop texts to this number"
                    />
                </div>
            </template>

            <template v-else>
                <p class="mt-2 text-muted-foreground">
                    We'll text you a 6-digit code to check the number is yours.
                </p>
                <form
                    class="mt-4 flex flex-wrap items-end gap-3"
                    @submit.prevent="requestCode"
                >
                    <div class="w-full max-w-xs">
                        <FormText
                            v-model="numberForm.phone"
                            label="Mobile number"
                            type="tel"
                            inputmode="tel"
                            autocomplete="tel"
                            placeholder="07700 900123"
                            :error="numberForm.errors.phone"
                        />
                    </div>
                    <Button
                        type="submit"
                        class="min-h-11"
                        :disabled="numberForm.processing || !service.ready"
                    >
                        {{ codeSentTo ? 'Send a new code' : 'Send me a code' }}
                    </Button>
                </form>

                <form
                    v-if="codeSentTo"
                    class="mt-6 flex flex-wrap items-end gap-3 border-t border-border pt-6"
                    @submit.prevent="confirmCode"
                >
                    <div class="w-full max-w-xs">
                        <FormText
                            v-model="codeForm.code"
                            label="Code from the text"
                            :hint="`We sent it to ${codeSentTo}.`"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            :maxlength="7"
                            :error="codeForm.errors.code"
                        />
                    </div>
                    <Button
                        type="submit"
                        class="min-h-11"
                        :disabled="codeForm.processing"
                    >
                        Confirm my number
                    </Button>
                </form>
            </template>
        </div>

        <!-- Choices -->
        <form class="space-y-6" @submit.prevent="save">
            <div class="rounded-2xl border border-border bg-card p-5 sm:p-6">
                <h3 class="flex items-center gap-2 text-lg font-semibold">
                    <BellRing
                        class="size-5 text-tyrian-600"
                        aria-hidden="true"
                    />
                    What to text me about
                </h3>
                <div class="mt-4 rounded-xl bg-muted/60 p-3">
                    <FormCheck
                        v-model="form.texts"
                        label="Send me text alerts"
                        :hint="
                            confirmed
                                ? 'Turn this off to pause all texts.'
                                : 'Confirm your number above first.'
                        "
                        :disabled="!confirmed"
                        :error="form.errors.texts"
                    />
                </div>
                <fieldset class="mt-4 space-y-1" :disabled="!form.texts">
                    <legend class="sr-only">Kinds of alert</legend>
                    <FormCheck
                        v-for="kind in kinds"
                        :key="kind.value"
                        v-model="form.kinds[kind.value]"
                        :label="kind.label"
                        :hint="
                            kind.allowed
                                ? kind.hint
                                : `${kind.hint} (not part of your role)`
                        "
                        :disabled="!kind.allowed || !form.texts"
                    />
                </fieldset>
            </div>

            <div class="rounded-2xl border border-border bg-card p-5 sm:p-6">
                <h3 class="text-lg font-semibold">Quiet hours</h3>
                <p class="mt-1 text-muted-foreground">
                    Texts that arrive in quiet hours wait until the morning and
                    come together in one text.
                </p>
                <div class="mt-4 grid max-w-md grid-cols-2 gap-4">
                    <FormText
                        v-model="form.quiet_from"
                        label="Quiet from"
                        type="time"
                        :error="form.errors.quiet_from"
                    />
                    <FormText
                        v-model="form.quiet_to"
                        label="Until"
                        type="time"
                        :error="form.errors.quiet_to"
                    />
                </div>
                <div class="mt-4">
                    <FormCheck
                        v-model="form.urgent_at_night"
                        label="Still text me about emergencies at night"
                        hint="For example no heating, a leak or a lock that won't close."
                    />
                </div>
            </div>

            <Button
                type="submit"
                class="min-h-11 px-6"
                :disabled="form.processing"
            >
                Save alert settings
            </Button>
        </form>

        <div
            v-if="recent.length"
            class="rounded-2xl border border-border bg-card"
        >
            <h3
                class="flex items-center gap-2 border-b border-border px-5 py-4 text-lg font-semibold sm:px-6"
            >
                <MessageSquareText
                    class="size-5 text-tyrian-600"
                    aria-hidden="true"
                />
                Your recent texts
            </h3>
            <ul class="divide-y divide-border">
                <li
                    v-for="text in recent"
                    :key="text.id"
                    class="space-y-1 px-5 py-4 sm:px-6"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <span class="font-medium">{{ text.kind }}</span>
                        <StatusBadge
                            :label="statusLabels[text.status] ?? text.status"
                            :tone="
                                text.status === 'sent'
                                    ? 'good'
                                    : text.status === 'failed'
                                      ? 'bad'
                                      : text.status === 'waiting'
                                        ? 'warn'
                                        : 'neutral'
                            "
                        />
                    </div>
                    <p class="text-[0.95rem]">{{ text.body }}</p>
                    <p class="text-sm text-muted-foreground">
                        {{ date(text.at, 'dateTime') }}
                        <template
                            v-if="text.status === 'waiting' && text.sendAfter"
                        >
                            , goes at {{ date(text.sendAfter, 'time') }}
                        </template>
                        <template v-if="text.error"
                            >. {{ text.error }}</template
                        >
                    </p>
                </li>
            </ul>
        </div>
    </div>
</template>
