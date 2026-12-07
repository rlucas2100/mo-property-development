<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import {
    Contact as ContactIcon,
    Globe,
    Mail,
    MessageSquareText,
    Pencil,
    Phone,
    Plus,
    Star,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useFilters } from '@/composables/useFilters';
import { mailUrl, smsUrl, telUrl } from '@/lib/contact';
import { plural } from '@/lib/format';
import { clean } from '@/lib/forms';
import { destroy, index, store, update } from '@/routes/admin/contacts';
import type { Option } from '@/types';

type ContactRow = {
    id: number;
    kind: string;
    kindLabel: string;
    trade: string | null;
    tradeLabel: string | null;
    name: string;
    company: string | null;
    displayName: string;
    phone: string | null;
    email: string | null;
    website: string | null;
    reference: string | null;
    notes: string | null;
    is_favourite: boolean;
    openJobs: number;
};

const props = defineProps<{
    contacts: ContactRow[];
    filters: { kind: string | null; q: string };
    kinds: Option[];
    trades: Option[];
}>();

const filters = useFilters(() => index.url(), {
    kind: props.filters.kind,
    q: props.filters.q,
});

/* Favourites first, then grouped by kind. */
const groups = computed(() => {
    const favourites = props.contacts.filter((c) => c.is_favourite);
    const rest = props.contacts.filter((c) => !c.is_favourite);
    const byKind = props.kinds
        .map((k) => ({
            key: k.value,
            label: k.label,
            items: rest.filter((c) => c.kind === k.value),
        }))
        .filter((g) => g.items.length);

    return favourites.length
        ? [
              { key: 'favourites', label: 'Favourites', items: favourites },
              ...byKind,
          ]
        : byKind;
});

const open = ref(false);
const editing = ref<ContactRow | null>(null);
const form = useForm({
    kind: 'contractor',
    trade: null as string | null,
    name: '',
    company: '',
    phone: '',
    email: '',
    website: '',
    reference: '',
    notes: '',
    is_favourite: false,
});

function startAdding(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    open.value = true;
}

function startEditing(contact: ContactRow): void {
    editing.value = contact;
    form.clearErrors();
    form.kind = contact.kind;
    form.trade = contact.trade;
    form.name = contact.name;
    form.company = contact.company ?? '';
    form.phone = contact.phone ?? '';
    form.email = contact.email ?? '';
    form.website = contact.website ?? '';
    form.reference = contact.reference ?? '';
    form.notes = contact.notes ?? '';
    form.is_favourite = contact.is_favourite;
    open.value = true;
}

function submit(): void {
    const send = form.transform((data) =>
        clean({
            ...data,
            trade: data.kind === 'contractor' ? data.trade : null,
        }),
    );
    const done = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (editing.value) {
        send.put(update.url(editing.value.id), done);
    } else {
        send.post(store.url(), done);
    }
}

function toggleFavourite(contact: ContactRow): void {
    router.put(
        update.url(contact.id),
        { is_favourite: !contact.is_favourite },
        { preserveScroll: true },
    );
}
</script>

<template>
    <PageHeader
        title="Contacts"
        description="Tradespeople, the council, insurers and everyone else you call about the homes."
    >
        <template #actions>
            <Button class="min-h-11" @click="startAdding"
                ><Plus /> Add a contact</Button
            >
        </template>
    </PageHeader>

    <div class="space-y-6">
        <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_16rem]">
            <FormText
                v-model="filters.q"
                label="Search contacts"
                sr-label
                type="search"
                placeholder="Search by name, trade or number"
            />
            <FormSelect
                v-model="filters.kind"
                label="Kind"
                sr-label
                :options="kinds"
                placeholder="Everyone"
            />
        </div>

        <section
            v-for="group in groups"
            :key="group.key"
            :aria-labelledby="`group-${group.key}`"
        >
            <h2 :id="`group-${group.key}`" class="mb-3 text-lg font-semibold">
                {{ group.label }}
            </h2>
            <ul class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                <li
                    v-for="c in group.items"
                    :key="c.id"
                    class="flex flex-col rounded-xl border border-border bg-card p-5"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-lg font-semibold">{{ c.name }}</p>
                            <p class="text-muted-foreground">
                                {{
                                    [c.tradeLabel ?? c.kindLabel, c.company]
                                        .filter(Boolean)
                                        .join(', ')
                                }}
                            </p>
                        </div>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-10 shrink-0"
                            :aria-pressed="c.is_favourite"
                            :aria-label="
                                c.is_favourite
                                    ? `Remove ${c.name} from favourites`
                                    : `Add ${c.name} to favourites`
                            "
                            @click="toggleFavourite(c)"
                        >
                            <Star
                                :class="
                                    c.is_favourite
                                        ? 'fill-gold-500 text-gold-600'
                                        : 'text-muted-foreground'
                                "
                            />
                        </Button>
                    </div>
                    <p v-if="c.phone" class="mt-3 font-medium">{{ c.phone }}</p>
                    <p v-if="c.reference" class="text-sm text-muted-foreground">
                        Account or reference: {{ c.reference }}
                    </p>
                    <p
                        v-if="c.openJobs"
                        class="mt-1 text-sm font-medium text-warn"
                    >
                        {{ plural(c.openJobs, 'open job') }}
                    </p>
                    <p v-if="c.notes" class="mt-2 line-clamp-3 text-sm">
                        {{ c.notes }}
                    </p>
                    <div class="mt-auto flex flex-wrap gap-2 pt-4">
                        <Button
                            v-if="telUrl(c.phone)"
                            as-child
                            variant="outline"
                            size="sm"
                            class="min-h-10"
                        >
                            <a :href="telUrl(c.phone) ?? undefined"
                                ><Phone /> Call</a
                            >
                        </Button>
                        <Button
                            v-if="smsUrl(c.phone)"
                            as-child
                            variant="outline"
                            size="sm"
                            class="min-h-10"
                        >
                            <a :href="smsUrl(c.phone) ?? undefined"
                                ><MessageSquareText /> Text</a
                            >
                        </Button>
                        <Button
                            v-if="mailUrl(c.email)"
                            as-child
                            variant="outline"
                            size="sm"
                            class="min-h-10"
                        >
                            <a :href="mailUrl(c.email) ?? undefined"
                                ><Mail /> Email</a
                            >
                        </Button>
                        <Button
                            v-if="c.website"
                            as-child
                            variant="ghost"
                            size="sm"
                            class="min-h-10"
                        >
                            <a :href="c.website" target="_blank" rel="noopener"
                                ><Globe /> Website</a
                            >
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            class="min-h-10"
                            @click="startEditing(c)"
                            ><Pencil /> Change</Button
                        >
                    </div>
                </li>
            </ul>
        </section>

        <EmptyState
            v-if="!contacts.length"
            :icon="ContactIcon"
            :title="
                filters.q || filters.kind ? 'Nobody matches' : 'No contacts yet'
            "
            :description="
                filters.q || filters.kind
                    ? 'Try a different search.'
                    : 'Add your gas engineer, plumber, electrician and the council, so their numbers are one tap away.'
            "
        />
    </div>

    <Dialog v-model:open="open">
        <DialogContent class="max-h-[92svh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="text-xl">{{
                    editing ? `Change ${editing.name}` : 'Add a contact'
                }}</DialogTitle>
                <DialogDescription class="sr-only"
                    >Their details.</DialogDescription
                >
            </DialogHeader>
            <form id="contact-form" class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormSelect
                        v-model="form.kind"
                        label="Kind"
                        :options="kinds"
                        :error="form.errors.kind"
                    />
                    <FormSelect
                        v-if="form.kind === 'contractor'"
                        v-model="form.trade"
                        label="Trade"
                        optional
                        :options="trades"
                        placeholder="Choose a trade"
                        :error="form.errors.trade"
                    />
                </div>
                <FormText
                    v-model="form.name"
                    label="Name"
                    :maxlength="120"
                    autocomplete="off"
                    :error="form.errors.name"
                />
                <FormText
                    v-model="form.company"
                    label="Company"
                    optional
                    :maxlength="120"
                    autocomplete="off"
                    :error="form.errors.company"
                />
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormText
                        v-model="form.phone"
                        label="Phone"
                        type="tel"
                        inputmode="tel"
                        optional
                        autocomplete="off"
                        :error="form.errors.phone"
                    />
                    <FormText
                        v-model="form.email"
                        label="Email"
                        type="email"
                        inputmode="email"
                        optional
                        autocomplete="off"
                        :error="form.errors.email"
                    />
                </div>
                <FormText
                    v-model="form.website"
                    label="Website"
                    type="url"
                    optional
                    :error="form.errors.website"
                />
                <FormText
                    v-model="form.reference"
                    label="Account number or reference"
                    optional
                    :maxlength="80"
                    :error="form.errors.reference"
                />
                <FormTextarea
                    v-model="form.notes"
                    label="Notes"
                    optional
                    :rows="3"
                    :maxlength="5000"
                    :error="form.errors.notes"
                />
                <FormCheck
                    v-model="form.is_favourite"
                    label="Show at the top as a favourite"
                />
            </form>
            <DialogFooter class="gap-2 sm:justify-between">
                <ConfirmButton
                    v-if="editing"
                    :href="destroy.url(editing.id)"
                    method="delete"
                    :title="`Remove ${editing.name}?`"
                    description="Repairs and costs linked to them keep their history."
                    confirm-label="Remove"
                    variant="ghost"
                    danger
                    label="Remove"
                    @done="open = false"
                />
                <span class="flex gap-2">
                    <DialogClose as-child>
                        <Button variant="outline" class="min-h-11"
                            >Cancel</Button
                        >
                    </DialogClose>
                    <Button
                        type="submit"
                        form="contact-form"
                        class="min-h-11"
                        :disabled="form.processing"
                        >Save</Button
                    >
                </span>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
