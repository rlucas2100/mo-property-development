<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    FileText,
    Mail,
    MessageCircle,
    MessageSquareText,
    Pencil,
    Phone,
    Plus,
} from '@lucide/vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import Prose from '@/components/Prose.vue';
import { Button } from '@/components/ui/button';
import { mailUrl, smsUrl, telUrl, whatsappMessageUrl } from '@/lib/contact';
import { date, money, relative } from '@/lib/format';
import { toneFor } from '@/lib/ui';
import { create as newMessage } from '@/routes/admin/messages';
import { create as newTenancy } from '@/routes/admin/tenancies';
import { destroy, edit, index } from '@/routes/admin/tenants';

const props = defineProps<{
    tenant: {
        id: number;
        name: string;
        first_name: string;
        last_name: string | null;
        email: string | null;
        phone: string | null;
        emergency_name: string | null;
        emergency_phone: string | null;
        right_to_rent_checked_on: string | null;
        right_to_rent_expires_on: string | null;
        notes: string | null;
        isSample: boolean;
        rightToRentDue: boolean;
    };
    tenancies: {
        id: number;
        place: string;
        status: string;
        statusLabel: string;
        startsOn: string;
        endsOn: string | null;
        rent: string;
        balance: number;
        url: string;
    }[];
    messages: {
        id: number;
        receivedAt: string;
        short: string;
        status: string;
        url: string;
    }[];
    issues: {
        id: number;
        reference: string;
        title: string;
        status: string;
        statusLabel: string;
        open: boolean;
        url: string;
    }[];
    documents: {
        id: number;
        title: string;
        name: string | null;
        url: string;
        created_at: string | null;
    }[];
}>();

const contactLinks = [
    {
        key: 'call',
        label: 'Call',
        icon: Phone,
        href: telUrl(props.tenant.phone),
    },
    {
        key: 'text',
        label: 'Text',
        icon: MessageSquareText,
        href: smsUrl(props.tenant.phone),
    },
    {
        key: 'whatsapp',
        label: 'WhatsApp',
        icon: MessageCircle,
        href: whatsappMessageUrl(props.tenant.phone),
    },
    {
        key: 'email',
        label: 'Email',
        icon: Mail,
        href: mailUrl(props.tenant.email),
    },
].filter((link) => link.href);
</script>

<template>
    <PageHeader
        :title="tenant.name"
        :description="
            tenancies.find((t) => t.status !== 'ended')?.place ??
            'No current home'
        "
        :back="{ href: index.url(), label: 'Tenants' }"
    >
        <template #meta>
            <StatusBadge
                v-if="tenant.isSample"
                label="Made-up sample"
                tone="neutral"
            />
        </template>
        <template #actions>
            <Button as-child variant="outline" class="min-h-10">
                <Link :href="edit.url(tenant.id)"
                    ><Pencil /> Change details</Link
                >
            </Button>
            <Button as-child variant="outline" class="min-h-10">
                <Link :href="newMessage.url({ query: { tenant: tenant.id } })"
                    ><MessageSquareText /> Add a message</Link
                >
            </Button>
        </template>
    </PageHeader>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <p
                v-if="tenant.rightToRentDue"
                class="flex gap-3 rounded-xl border border-warn/30 bg-warn-soft px-5 py-4 text-warn"
                role="note"
            >
                <AlertTriangle
                    class="mt-0.5 size-5 shrink-0"
                    aria-hidden="true"
                />
                <span>
                    Their right to rent runs out on
                    {{ date(tenant.right_to_rent_expires_on, 'long') }}. Check
                    it again before then, and keep a copy.
                </span>
            </p>

            <Panel title="Tenancies">
                <template #actions>
                    <Button as-child variant="ghost" size="sm" class="min-h-9">
                        <Link
                            :href="
                                newTenancy.url({ query: { tenant: tenant.id } })
                            "
                            ><Plus /> Add one</Link
                        >
                    </Button>
                </template>
                <ul v-if="tenancies.length" class="space-y-3">
                    <li v-for="t in tenancies" :key="t.id">
                        <Link
                            :href="t.url"
                            class="group block rounded-xl border border-border p-4 transition-colors hover:border-tyrian-400"
                        >
                            <span
                                class="flex flex-wrap items-start justify-between gap-2"
                            >
                                <span
                                    class="text-lg font-semibold group-hover:underline group-hover:underline-offset-4"
                                    >{{ t.place }}</span
                                >
                                <StatusBadge
                                    :label="t.statusLabel"
                                    :tone="toneFor(t.status)"
                                />
                            </span>
                            <span class="mt-1 block text-muted-foreground">
                                From {{ date(t.startsOn, 'long')
                                }}<template v-if="t.endsOn">
                                    to {{ date(t.endsOn, 'long') }}</template
                                >. Rent {{ t.rent }}.
                            </span>
                            <span
                                v-if="t.status !== 'ended' || t.balance"
                                class="mt-1 block text-sm font-medium"
                                :class="
                                    t.balance > 0 ? 'text-bad' : 'text-good'
                                "
                            >
                                {{
                                    t.balance > 0
                                        ? `${money(t.balance)} owed`
                                        : t.balance < 0
                                          ? `${money(-t.balance)} in credit`
                                          : 'Rent up to date'
                                }}
                            </span>
                        </Link>
                    </li>
                </ul>
                <p v-else class="text-muted-foreground">No tenancy yet.</p>
            </Panel>

            <Panel title="Messages">
                <ul v-if="messages.length" class="divide-y divide-border">
                    <li v-for="m in messages" :key="m.id">
                        <Link
                            :href="m.url"
                            class="flex items-start justify-between gap-3 py-3 hover:text-primary"
                        >
                            <span>{{ m.short }}</span>
                            <span
                                class="shrink-0 text-sm text-muted-foreground"
                                >{{ relative(m.receivedAt) }}</span
                            >
                        </Link>
                    </li>
                </ul>
                <p v-else class="text-muted-foreground">
                    No messages from {{ tenant.first_name }} yet.
                </p>
            </Panel>

            <Panel title="Repairs and complaints">
                <ul v-if="issues.length" class="divide-y divide-border">
                    <li v-for="i in issues" :key="i.id">
                        <Link
                            :href="i.url"
                            class="flex flex-wrap items-center justify-between gap-3 py-3 hover:text-primary"
                        >
                            <span
                                ><span class="text-muted-foreground">{{
                                    i.reference
                                }}</span>
                                {{ i.title }}</span
                            >
                            <StatusBadge
                                :label="i.statusLabel"
                                :tone="toneFor(i.status)"
                            />
                        </Link>
                    </li>
                </ul>
                <p v-else class="text-muted-foreground">Nothing reported.</p>
            </Panel>
        </div>

        <div class="space-y-6">
            <Panel title="Contact">
                <dl class="space-y-3">
                    <div v-if="tenant.phone">
                        <dt class="text-sm text-muted-foreground">Mobile</dt>
                        <dd class="font-medium">{{ tenant.phone }}</dd>
                    </div>
                    <div v-if="tenant.email">
                        <dt class="text-sm text-muted-foreground">Email</dt>
                        <dd class="font-medium break-all">
                            {{ tenant.email }}
                        </dd>
                    </div>
                </dl>
                <div
                    v-if="contactLinks.length"
                    class="mt-4 flex flex-wrap gap-2"
                >
                    <Button
                        v-for="link in contactLinks"
                        :key="link.key"
                        as-child
                        variant="outline"
                        size="sm"
                        class="min-h-10"
                    >
                        <a
                            :href="link.href ?? undefined"
                            :target="
                                link.key === 'whatsapp' ? '_blank' : undefined
                            "
                            rel="noopener"
                        >
                            <component :is="link.icon" /> {{ link.label }}
                        </a>
                    </Button>
                </div>
                <p
                    v-if="!tenant.phone && !tenant.email"
                    class="text-muted-foreground"
                >
                    No phone or email saved.
                </p>
            </Panel>

            <Panel title="Right to rent and emergencies">
                <dl class="space-y-3">
                    <div>
                        <dt class="text-sm text-muted-foreground">
                            Right to rent checked
                        </dt>
                        <dd class="font-medium">
                            {{
                                tenant.right_to_rent_checked_on
                                    ? date(
                                          tenant.right_to_rent_checked_on,
                                          'long',
                                      )
                                    : 'Not recorded'
                            }}
                        </dd>
                    </div>
                    <div v-if="tenant.right_to_rent_expires_on">
                        <dt class="text-sm text-muted-foreground">
                            Their permission runs out
                        </dt>
                        <dd class="font-medium">
                            {{ date(tenant.right_to_rent_expires_on, 'long') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-muted-foreground">
                            Emergency contact
                        </dt>
                        <dd class="font-medium">
                            <template
                                v-if="
                                    tenant.emergency_name ||
                                    tenant.emergency_phone
                                "
                            >
                                {{ tenant.emergency_name }}
                                <a
                                    v-if="telUrl(tenant.emergency_phone)"
                                    :href="
                                        telUrl(tenant.emergency_phone) ??
                                        undefined
                                    "
                                    class="block text-primary underline underline-offset-4"
                                    >{{ tenant.emergency_phone }}</a
                                >
                            </template>
                            <template v-else>Not recorded</template>
                        </dd>
                    </div>
                </dl>
            </Panel>

            <Panel v-if="tenant.notes" title="Notes">
                <Prose :text="tenant.notes" />
            </Panel>

            <Panel title="Documents">
                <ul v-if="documents.length" class="space-y-2">
                    <li v-for="d in documents" :key="d.id">
                        <a
                            :href="d.url"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-start gap-2 text-primary underline underline-offset-4"
                        >
                            <FileText
                                class="mt-0.5 size-4 shrink-0"
                                aria-hidden="true"
                            />
                            {{ d.title }}
                        </a>
                    </li>
                </ul>
                <p v-else class="text-muted-foreground">
                    No documents. Add ID checks and agreements on the Documents
                    page.
                </p>
            </Panel>

            <ConfirmButton
                :href="destroy.url(tenant.id)"
                method="delete"
                :title="`Remove ${tenant.name}?`"
                description="Their details, messages and documents are removed. Only tenants who have moved out can be removed."
                confirm-label="Remove"
                variant="ghost"
                danger
                label="Remove this tenant"
            />
        </div>
    </div>
</template>
