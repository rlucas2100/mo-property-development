<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, Copy, Download } from '@lucide/vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import AutomationStatus from '@/components/admin/settings/AutomationStatus.vue';
import SettingsForm from '@/components/admin/settings/SettingsForm.vue';
import SmsSettings from '@/components/admin/settings/SmsSettings.vue';
import type { SmsStatus } from '@/components/admin/settings/SmsSettings.vue';
import { Button } from '@/components/ui/button';
import { copyText } from '@/lib/clipboard';
import { plural } from '@/lib/format';
import { landlords } from '@/routes';
import { agentGuide } from '@/routes/admin';
import {
    destroy as clearSample,
    refresh as refreshSample,
} from '@/routes/admin/sample-data';
import { geoip } from '@/routes/admin/settings';

type Settings = {
    brand_name: string;
    brand_tagline: string | null;
    contact_name: string;
    contact_phone: string | null;
    contact_whatsapp: string | null;
    contact_email: string | null;
    office_hours: string | null;
    emergency_note: string | null;
    notify_email: string | null;
    bank_details_note: string | null;
    response_targets: {
        emergency: number;
        urgent: number;
        routine: number;
        low: number;
    };
    digest_enabled: boolean;
    ai_summaries: boolean;
    mtd_enabled: boolean;
    analytics_enabled: boolean;
    analytics_raw_days: number;
    analytics_summary_months: number;
    sms_enabled: boolean;
    sms_monthly_cap: number;
    agency_enabled: boolean;
    agency_fees: string | null;
    agency_redress: string | null;
    agency_cmp: string | null;
    agency_cmp_url: string | null;
};

const props = defineProps<{
    settings: Settings;
    automation: Record<string, string | null>;
    claude: { configured: boolean; model: string | null };
    stripe: {
        enabled: boolean;
        keySet: boolean;
        webhookSet: boolean;
        webhookUrl: string;
    };
    cronUrl: string | null;
    mail: { sends: boolean; from: string | null };
    analytics: {
        geoip: boolean;
        geoipPath: string;
        events: number;
        url: string;
        downloadUrl: string;
    };
    sms: SmsStatus;
    sample: {
        tenants: number;
        tenancies: number;
        issues: number;
        messages: number;
        bookings: number;
        visits: number;
    };
}>();

const s = props.settings;
const text = (value: string | null) => value ?? '';

const business = useForm({
    brand_name: s.brand_name,
    brand_tagline: text(s.brand_tagline),
    contact_name: s.contact_name,
    contact_phone: text(s.contact_phone),
    contact_whatsapp: text(s.contact_whatsapp),
    contact_email: text(s.contact_email),
    office_hours: text(s.office_hours),
});

const tenants = useForm({
    emergency_note: text(s.emergency_note),
    bank_details_note: text(s.bank_details_note),
});

const repairs = useForm({ response_targets: { ...s.response_targets } });

const emails = useForm({
    notify_email: text(s.notify_email),
    digest_enabled: s.digest_enabled,
    ai_summaries: s.ai_summaries,
});

const money = useForm({ mtd_enabled: s.mtd_enabled });

const agency = useForm({
    agency_enabled: s.agency_enabled,
    agency_fees: text(s.agency_fees),
    agency_redress: text(s.agency_redress),
    agency_cmp: text(s.agency_cmp),
    agency_cmp_url: text(s.agency_cmp_url),
});
/* As saved: the Landlords page takes enquiries once both are filled in. */
const agencyOpen = Boolean(s.agency_fees?.trim() && s.agency_redress?.trim());

const visitors = useForm({
    analytics_enabled: s.analytics_enabled,
    analytics_raw_days: s.analytics_raw_days,
    analytics_summary_months: s.analytics_summary_months,
});

/* Reply targets, in hours, offered as plain choices. */
const hours = (list: number[]) =>
    list.map((h) => ({
        value: h,
        label:
            h < 24
                ? plural(h, 'hour')
                : h % 168 === 0
                  ? plural(h / 168, 'week')
                  : plural(h / 24, 'day'),
    }));

const sampleTotal = Object.values(props.sample).reduce((sum, n) => sum + n, 0);

const sections = [
    { id: 'business', label: 'Your business' },
    { id: 'tenants', label: 'For tenants' },
    { id: 'repairs', label: 'Repair times' },
    { id: 'emails', label: 'Emails' },
    { id: 'texts', label: 'Text alerts' },
    { id: 'money', label: 'Money and payments' },
    { id: 'agency', label: 'For other landlords' },
    { id: 'visitors', label: 'Visitor statistics' },
    { id: 'automatic', label: 'Automatic jobs' },
    ...(sampleTotal ? [{ id: 'sample', label: 'Sample data' }] : []),
];
</script>

<template>
    <PageHeader
        title="Settings"
        description="How the website and the admin work for you."
    />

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
            <Panel
                id="business"
                title="Your business"
                description="Shown on the website, in emails and on tenants' private pages."
                class="scroll-mt-20"
            >
                <SettingsForm :form="business">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormText
                            v-model="business.brand_name"
                            label="Business name"
                            :maxlength="60"
                            :error="business.errors.brand_name"
                        />
                        <FormText
                            v-model="business.contact_name"
                            label="Contact name"
                            hint="Who tenants and guests deal with."
                            :maxlength="60"
                            :error="business.errors.contact_name"
                        />
                    </div>
                    <FormText
                        v-model="business.brand_tagline"
                        label="One line about the business"
                        optional
                        :maxlength="200"
                        :error="business.errors.brand_tagline"
                    />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormText
                            v-model="business.contact_phone"
                            label="Phone"
                            type="tel"
                            optional
                            :error="business.errors.contact_phone"
                        />
                        <FormText
                            v-model="business.contact_whatsapp"
                            label="WhatsApp number"
                            type="tel"
                            optional
                            :error="business.errors.contact_whatsapp"
                        />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormText
                            v-model="business.contact_email"
                            label="Email"
                            type="email"
                            optional
                            :error="business.errors.contact_email"
                        />
                        <FormText
                            v-model="business.office_hours"
                            label="When you answer"
                            optional
                            :maxlength="120"
                            :error="business.errors.office_hours"
                        />
                    </div>
                </SettingsForm>
            </Panel>

            <Panel
                id="tenants"
                title="For tenants"
                description="Shown on every tenant's private page."
                class="scroll-mt-20"
            >
                <SettingsForm :form="tenants">
                    <FormTextarea
                        v-model="tenants.emergency_note"
                        label="What to do in an emergency"
                        optional
                        :rows="3"
                        :maxlength="600"
                        :error="tenants.errors.emergency_note"
                    />
                    <FormTextarea
                        v-model="tenants.bank_details_note"
                        label="How to pay the rent"
                        optional
                        hint="Don't put full bank details here. Tenants have them in their agreement."
                        :rows="3"
                        :maxlength="600"
                        :error="tenants.errors.bank_details_note"
                    />
                </SettingsForm>
            </Panel>

            <Panel
                id="repairs"
                title="How quickly to reply to repairs"
                description="A repair shows as overdue if nobody has replied by then."
                class="scroll-mt-20"
            >
                <SettingsForm :form="repairs">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormSelect
                            v-model="repairs.response_targets.emergency"
                            label="Emergencies"
                            :options="hours([4, 12, 24, 48])"
                        />
                        <FormSelect
                            v-model="repairs.response_targets.urgent"
                            label="Urgent"
                            :options="hours([24, 48, 72, 120])"
                        />
                        <FormSelect
                            v-model="repairs.response_targets.routine"
                            label="Routine"
                            :options="hours([168, 336, 672])"
                        />
                        <FormSelect
                            v-model="repairs.response_targets.low"
                            label="Low priority"
                            :options="hours([336, 672, 1344])"
                        />
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Awaab's Law will set legal deadlines for damp, mould and
                        emergencies in rented homes. It has no start date for
                        private landlords yet, so these are your own targets for
                        now.
                    </p>
                </SettingsForm>
            </Panel>

            <Panel id="emails" title="Emails" class="scroll-mt-20">
                <p
                    v-if="mail.sends"
                    class="mb-5 flex items-start gap-2 font-medium text-good"
                >
                    <CircleCheck
                        class="mt-0.5 size-5 shrink-0"
                        aria-hidden="true"
                    />
                    Emails are sent<template v-if="mail.from">
                        from {{ mail.from }}</template
                    >.
                </p>
                <p
                    v-else
                    class="mb-5 flex items-start gap-2 font-medium text-warn"
                >
                    <CircleAlert
                        class="mt-0.5 size-5 shrink-0"
                        aria-hidden="true"
                    />
                    Emails aren't being sent yet. Ryan needs to add the email
                    settings on the server.
                </p>
                <SettingsForm :form="emails">
                    <FormText
                        v-model="emails.notify_email"
                        label="Who gets alert emails"
                        optional
                        hint="New enquiries, urgent repairs and messages. Separate more than one address with commas."
                        :maxlength="500"
                        :error="emails.errors.notify_email"
                    />
                    <FormCheck
                        v-model="emails.digest_enabled"
                        label="Send a short email each morning with what needs doing"
                    />
                    <FormCheck
                        v-model="emails.ai_summaries"
                        :disabled="!claude.configured"
                        label="Use Claude to write the short version of long messages"
                        :hint="
                            claude.configured
                                ? 'Long messages are sent to Anthropic to be summarised. Turn this off to keep everything on your own server.'
                                : 'Needs a Claude API key in the server settings. Until then, a simpler short version is made here.'
                        "
                        :error="emails.errors.ai_summaries"
                    />
                </SettingsForm>
            </Panel>

            <Panel id="texts" title="Text alerts" class="scroll-mt-20">
                <SmsSettings
                    :sms="sms"
                    :enabled="settings.sms_enabled"
                    :cap="settings.sms_monthly_cap"
                />
            </Panel>

            <Panel id="money" title="Money and payments" class="scroll-mt-20">
                <SettingsForm :form="money">
                    <FormCheck
                        v-model="money.mtd_enabled"
                        label="Show Making Tax Digital quarters on the Money page"
                        hint="For landlords whose income from rent is over £50,000 a year from April 2026 (£30,000 from April 2027)."
                    />
                </SettingsForm>
                <div class="mt-6 border-t border-border pt-5">
                    <h3 class="font-semibold">Card payments (Stripe)</h3>
                    <p
                        v-if="stripe.enabled"
                        class="mt-2 flex items-start gap-2 font-medium text-good"
                    >
                        <CircleCheck
                            class="mt-0.5 size-5 shrink-0"
                            aria-hidden="true"
                        />
                        On. Payment links can be made on each tenancy.
                    </p>
                    <template v-else>
                        <p class="mt-2 text-muted-foreground">
                            Off. To take card payments, Ryan adds a Stripe
                            restricted key and the webhook signing secret to the
                            server settings.
                        </p>
                        <ul class="mt-2 space-y-1 text-sm">
                            <li>
                                {{
                                    stripe.keySet
                                        ? 'Key added'
                                        : 'Key not added yet'
                                }}
                            </li>
                            <li>
                                {{
                                    stripe.webhookSet
                                        ? 'Webhook secret added'
                                        : 'Webhook secret not added yet. It is needed: payments are only marked as paid when Stripe confirms them.'
                                }}
                            </li>
                        </ul>
                    </template>
                    <Button
                        variant="outline"
                        size="sm"
                        class="mt-3 min-h-10"
                        @click="
                            copyText(stripe.webhookUrl, 'Webhook link copied.')
                        "
                    >
                        <Copy /> Copy the webhook link for Stripe
                    </Button>
                </div>
            </Panel>

            <Panel
                id="agency"
                title="Letting and managing for other landlords"
                description="The Landlords page, where owners can ask you to let or look after their homes for a fee."
                class="scroll-mt-20"
            >
                <SettingsForm :form="agency">
                    <FormCheck
                        v-model="agency.agency_enabled"
                        label="Show the Landlords page on the website"
                        hint="It's in the menu as Landlords, and in the footer."
                    />
                    <p
                        class="flex items-start gap-2 rounded-lg px-4 py-3"
                        :class="
                            agencyOpen
                                ? 'bg-good-soft text-good'
                                : 'bg-warn-soft text-warn'
                        "
                    >
                        <component
                            :is="agencyOpen ? CircleCheck : CircleAlert"
                            class="mt-0.5 size-5 shrink-0"
                            aria-hidden="true"
                        />
                        <span>{{
                            agencyOpen
                                ? 'The page shows your fees and schemes, and asks landlords to get in touch.'
                                : 'Until your fees and your redress scheme are filled in and saved, the page only asks landlords to register their interest. The law asks agents to publish both before taking on any home.'
                        }}</span>
                    </p>
                    <FormTextarea
                        v-model="agency.agency_fees"
                        label="Your fees for landlords"
                        optional
                        hint="One fee a line, including VAT, like this: Finding a tenant: one month's rent, including VAT"
                        :rows="5"
                        :maxlength="3000"
                        :error="agency.errors.agency_fees"
                    />
                    <FormText
                        v-model="agency.agency_redress"
                        label="Your redress scheme"
                        optional
                        hint="Its name and your membership number. Every letting and managing agent must belong to one."
                        :maxlength="200"
                        :error="agency.errors.agency_redress"
                    />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormText
                            v-model="agency.agency_cmp"
                            label="Your client money protection scheme"
                            optional
                            hint="Its name and your membership number. Needed if you hold landlords' or tenants' money."
                            :maxlength="200"
                            :error="agency.errors.agency_cmp"
                        />
                        <FormText
                            v-model="agency.agency_cmp_url"
                            label="Link to your certificate"
                            type="url"
                            inputmode="url"
                            optional
                            hint="The scheme gives you one. It must be on your website."
                            :maxlength="500"
                            :error="agency.errors.agency_cmp_url"
                        />
                    </div>
                </SettingsForm>
                <p
                    class="mt-5 border-t border-border pt-4 text-muted-foreground"
                >
                    New to this? The
                    <Link
                        :href="agentGuide.url()"
                        class="font-medium text-primary underline underline-offset-4"
                        >agent guide</Link
                    >
                    explains what to sort out first.
                    <template v-if="s.agency_enabled">
                        <a
                            :href="landlords.url()"
                            target="_blank"
                            rel="noopener"
                            class="font-medium text-primary underline underline-offset-4"
                            >See the Landlords page<span class="sr-only">
                                (opens in a new tab)</span
                            ></a
                        >.
                    </template>
                </p>
            </Panel>

            <Panel
                id="visitors"
                title="Visitor statistics"
                description="Only from visitors who say yes in the cookie banner. No addresses or exact locations are kept."
                class="scroll-mt-20"
            >
                <SettingsForm :form="visitors">
                    <FormCheck
                        v-model="visitors.analytics_enabled"
                        label="Count visits to the website"
                    />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormSelect
                            v-model="visitors.analytics_raw_days"
                            label="Keep each visit's details for"
                            :options="
                                [90, 180, 365].map((d) => ({
                                    value: d,
                                    label: d === 365 ? 'A year' : `${d} days`,
                                }))
                            "
                        />
                        <FormSelect
                            v-model="visitors.analytics_summary_months"
                            label="Keep daily totals for"
                            :options="
                                [12, 24, 36, 60].map((m) => ({
                                    value: m,
                                    label: `${m / 12} year${m === 12 ? '' : 's'}`,
                                }))
                            "
                        />
                    </div>
                    <p class="text-sm text-muted-foreground">
                        Older details are deleted by themselves. The privacy
                        page tells visitors these times.
                    </p>
                </SettingsForm>
                <div class="mt-6 border-t border-border pt-5">
                    <h3 class="font-semibold">Visitors' towns</h3>
                    <p
                        v-if="analytics.geoip"
                        class="mt-2 flex items-start gap-2 font-medium text-good"
                    >
                        <CircleCheck
                            class="mt-0.5 size-5 shrink-0"
                            aria-hidden="true"
                        />
                        The location database is in place.
                    </p>
                    <template v-else>
                        <p class="mt-2 text-muted-foreground">
                            To see which town visitors are in, add the free
                            DB-IP database. The server can fetch it (about 100
                            MB), or Ryan can upload it to
                            <code class="rounded bg-muted px-1">{{
                                analytics.geoipPath
                            }}</code
                            >.
                        </p>
                        <div class="mt-3">
                            <ConfirmButton
                                :href="geoip.url()"
                                method="post"
                                title="Fetch the location database?"
                                description="It's about 100 MB and can take a minute or two."
                                confirm-label="Fetch it"
                                variant="outline"
                                size="sm"
                            >
                                <Download /> Fetch it now
                            </ConfirmButton>
                        </div>
                    </template>
                    <p class="mt-3 text-sm">
                        {{ plural(analytics.events, 'real visit') }} counted so
                        far.
                        <Link
                            :href="analytics.url"
                            class="font-medium text-primary underline underline-offset-4"
                            >See the statistics</Link
                        >
                    </p>
                </div>
            </Panel>

            <Panel id="automatic" title="Automatic jobs" class="scroll-mt-20">
                <AutomationStatus
                    :automation="automation"
                    :cron-url="cronUrl"
                />
            </Panel>

            <Panel
                v-if="sampleTotal"
                id="sample"
                title="Made-up sample data"
                class="scroll-mt-20"
            >
                <p>
                    The admin came with made-up tenants, repairs, messages and
                    visits to show how it works:
                    {{
                        [
                            plural(sample.tenants, 'tenant'),
                            plural(sample.issues, 'repair'),
                            plural(sample.messages, 'message'),
                            plural(sample.bookings, 'booking'),
                            plural(sample.visits, 'visit'),
                        ].join(', ')
                    }}. Remove them before using the admin for real. Your homes
                    and settings are kept.
                </p>
                <p class="mt-3 text-muted-foreground">
                    Changed how a home is let? Make the sample data again so it
                    fits the homes as they are now.
                </p>
                <template #footer>
                    <div class="flex flex-wrap gap-2">
                        <ConfirmButton
                            :href="refreshSample.url()"
                            method="post"
                            title="Make the sample data again?"
                            description="The made-up tenants, repairs, messages, bookings and visits are replaced with a fresh set that fits your homes as they are now. Anything you added yourself is kept. This can take a minute."
                            confirm-label="Make it again"
                            cancel-label="Not now"
                            :danger="false"
                            label="Make sample data again"
                        />
                        <ConfirmButton
                            :href="clearSample.url()"
                            method="delete"
                            title="Remove all the made-up sample data?"
                            description="The sample tenants, tenancies, repairs, messages, bookings and visits are deleted. Anything you added yourself is kept."
                            confirm-label="Remove sample data"
                            danger
                            label="Remove sample data"
                        />
                    </div>
                </template>
            </Panel>
        </div>
    </div>
</template>
