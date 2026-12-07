<script setup lang="ts">
/* Text message alerts: on or off, the monthly limit, who gets them, and the latest texts. */
import { Link, useForm } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck } from '@lucide/vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import SettingsForm from '@/components/admin/settings/SettingsForm.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { money, plural, relative } from '@/lib/format';

export type SmsStatus = {
    provider: string;
    ready: boolean;
    enabled: boolean;
    from: string | null;
    cap: number;
    month: { texts: number; segments: number; cost: number; price: number };
    people: { name: string; number: string | null; kinds: string[] }[];
    recent: {
        id: number;
        to: string;
        kind: string;
        body: string;
        status: string;
        error: string | null;
        at: string | null;
        sendAfter: string | null;
    }[];
    alertsUrl: string;
};

const props = defineProps<{ sms: SmsStatus; enabled: boolean; cap: number }>();

const form = useForm({
    sms_enabled: props.enabled,
    sms_monthly_cap: props.cap,
});

const caps = [0, 50, 100, 150, 250, 500, 1000].map((n) => ({
    value: n,
    label: n === 0 ? 'No limit' : `${n} texts a month`,
}));
const states: Record<
    string,
    { label: string; tone: 'good' | 'warn' | 'bad' | 'neutral' }
> = {
    sent: { label: 'Sent', tone: 'good' },
    waiting: { label: 'Waiting for the morning', tone: 'warn' },
    failed: { label: "Didn't send", tone: 'bad' },
    skipped: { label: 'Not sent', tone: 'neutral' },
};
</script>

<template>
    <div class="space-y-6">
        <p
            v-if="sms.ready"
            class="flex items-start gap-2 font-medium text-good"
        >
            <CircleCheck class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            Texts are sent through {{ sms.provider
            }}<template v-if="sms.from"> from {{ sms.from }}</template>.
        </p>
        <div
            v-else
            class="flex gap-3 rounded-xl border border-warn/30 bg-warn-soft px-5 py-4 text-warn"
        >
            <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <p>
                Texts can't be sent yet. Ryan needs to add the Twilio account
                details to the server settings. Until then, alerts still arrive
                by email.
            </p>
        </div>

        <SettingsForm :form="form">
            <FormCheck
                v-model="form.sms_enabled"
                label="Send text alerts"
                hint="Each person chooses which alerts they get, and quiet hours, on their own Alerts page."
            />
            <FormSelect
                v-model="form.sms_monthly_cap"
                label="Most texts a month, for everyone together"
                :options="caps"
                :hint="`Each text costs about ${sms.month.price < 100 ? `${sms.month.price}p` : money(sms.month.price)}. When the limit is reached, alerts carry on by email.`"
            />
        </SettingsForm>

        <dl class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-border p-4">
                <dt class="text-sm text-muted-foreground">Texts this month</dt>
                <dd class="tabular mt-1 text-2xl font-semibold">
                    {{ sms.month.texts }}
                </dd>
            </div>
            <div class="rounded-xl border border-border p-4">
                <dt class="text-sm text-muted-foreground">
                    Cost this month, roughly
                </dt>
                <dd class="tabular mt-1 text-2xl font-semibold">
                    {{ money(sms.month.cost) }}
                </dd>
            </div>
            <div class="rounded-xl border border-border p-4">
                <dt class="text-sm text-muted-foreground">Limit</dt>
                <dd class="mt-1 text-2xl font-semibold">
                    {{ sms.cap ? sms.cap : 'None' }}
                </dd>
            </div>
        </dl>

        <div>
            <h3 class="font-semibold">Who gets texts</h3>
            <ul v-if="sms.people.length" class="mt-2 divide-y divide-border">
                <li
                    v-for="person in sms.people"
                    :key="person.name"
                    class="py-2.5"
                >
                    <span class="font-medium">{{ person.name }}</span>
                    <span v-if="person.number" class="text-muted-foreground">
                        (number ending {{ person.number }})</span
                    >
                    <span class="block text-sm text-muted-foreground">{{
                        person.kinds.length
                            ? person.kinds.join(', ')
                            : 'No alerts chosen'
                    }}</span>
                </li>
            </ul>
            <p v-else class="mt-2 text-muted-foreground">
                Nobody yet. Each person adds and confirms their mobile number on
                their Alerts page.
            </p>
            <Link
                :href="sms.alertsUrl"
                class="mt-3 inline-block font-medium text-primary underline underline-offset-4"
                >Choose your own alerts</Link
            >
        </div>

        <div v-if="sms.recent.length">
            <h3 class="font-semibold">Latest texts</h3>
            <p class="text-sm text-muted-foreground">
                Texts only carry a first name, the home and a few words. Never a
                whole message.
            </p>
            <ul class="mt-2 divide-y divide-border">
                <li
                    v-for="text in sms.recent"
                    :key="text.id"
                    class="flex flex-wrap items-start justify-between gap-2 py-2.5"
                >
                    <span class="min-w-0">
                        <span class="block">{{ text.body }}</span>
                        <span class="block text-sm text-muted-foreground">
                            To {{ text.to }}, {{ text.kind.toLowerCase()
                            }}<template v-if="text.at"
                                >, {{ relative(text.at) }}</template
                            >
                            <template v-if="text.error"
                                >. {{ text.error }}</template
                            >
                        </span>
                    </span>
                    <StatusBadge
                        :label="states[text.status]?.label ?? text.status"
                        :tone="states[text.status]?.tone ?? 'neutral'"
                    />
                </li>
            </ul>
            <p class="mt-2 text-sm text-muted-foreground">
                {{ plural(sms.month.segments, 'text part') }} used this month.
                Long texts count as more than one.
            </p>
        </div>
    </div>
</template>
