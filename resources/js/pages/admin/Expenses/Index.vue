<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { CircleCheck, Paperclip, Pencil, Plus, Receipt } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormMoney from '@/components/admin/form/FormMoney.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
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
import { date, today } from '@/lib/format';
import { destroy, index, store, update } from '@/routes/admin/expenses';
import type { ContactOption, HomeOption, Option, Paginated } from '@/types';

type ExpenseRow = {
    id: number;
    property_id: number | null;
    issue_id: number | null;
    contact_id: number | null;
    category: string;
    categoryLabel: string;
    description: string;
    supplier: string | null;
    amount: string;
    amountLabel: string;
    due_on: string | null;
    paid_on: string | null;
    property: string | null;
    issue: { reference: string; url: string } | null;
    receipts: { id: number; title: string; name: string | null; url: string }[];
};

const props = defineProps<{
    expenses: Paginated<ExpenseRow>;
    total: string;
    filters: {
        year: string;
        property: number | null;
        category: string | null;
        unpaid: boolean;
    };
    years: string[];
    homes: HomeOption[];
    contacts: ContactOption[];
    categories: Option[];
}>();

const filters = useFilters(() => index.url(), {
    year: props.filters.year,
    property: props.filters.property,
    category: props.filters.category,
    unpaid: props.filters.unpaid,
});

/* One form for adding and changing a cost. */
const open = ref(false);
const editing = ref<ExpenseRow | null>(null);
const form = useForm({
    description: '',
    category: null as string | null,
    amount: '',
    paid: 'yes' as 'yes' | 'no',
    paid_on: today(),
    due_on: '',
    supplier: '',
    contact_id: null as number | null,
    property_id: null as number | null,
    receipt: null as File | null,
});

function startAdding(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    open.value = true;
}

function startEditing(row: ExpenseRow): void {
    editing.value = row;
    form.clearErrors();
    form.description = row.description;
    form.category = row.category;
    form.amount = row.amount;
    form.paid = row.paid_on ? 'yes' : 'no';
    form.paid_on = row.paid_on ?? today();
    form.due_on = row.due_on ?? '';
    form.supplier = row.contact_id ? '' : (row.supplier ?? '');
    form.contact_id = row.contact_id;
    form.property_id = row.property_id;
    form.receipt = null;
    open.value = true;
}

function submit(): void {
    const send = form.transform((data) => ({
        description: data.description,
        category: data.category,
        amount: data.amount,
        paid_on: data.paid === 'yes' ? data.paid_on : null,
        due_on: data.paid === 'no' ? data.due_on || null : null,
        supplier: data.contact_id ? null : data.supplier || null,
        contact_id: data.contact_id,
        property_id: data.property_id,
        ...(data.receipt ? { receipt: data.receipt } : {}),
        ...(editing.value ? { _method: 'put' } : {}),
    }));
    send.post(editing.value ? update.url(editing.value.id) : store.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}

function markPaid(row: ExpenseRow): void {
    router.put(
        update.url(row.id),
        { paid_on: today() },
        { preserveScroll: true },
    );
}

const homeOptions = computed(() =>
    props.homes.map((h) => ({ value: h.id, label: h.name })),
);
</script>

<template>
    <PageHeader
        title="Spending"
        description="Costs for your homes, with the receipts kept here for the tax return."
    >
        <template #actions>
            <Button class="min-h-11" @click="startAdding"
                ><Plus /> Add a cost</Button
            >
        </template>
    </PageHeader>

    <div class="space-y-5">
        <div
            class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[10rem_minmax(0,1fr)_minmax(0,1fr)_auto] xl:items-end"
        >
            <FormSelect
                v-model="filters.year"
                label="Tax year"
                :options="years.map((y) => ({ value: y, label: y }))"
            />
            <FormSelect
                v-model="filters.property"
                label="Home"
                :options="homeOptions"
                placeholder="All homes"
            />
            <FormSelect
                v-model="filters.category"
                label="Type of cost"
                :options="categories"
                placeholder="All types"
            />
            <div class="pb-2">
                <FormCheck
                    v-model="filters.unpaid"
                    label="Only bills not paid yet"
                />
            </div>
        </div>

        <p class="text-lg">Total: <strong>{{ total }}</strong></p>

        <div
            v-if="expenses.data.length"
            class="overflow-x-auto rounded-xl border border-border bg-card"
        >
            <table class="w-full">
                <thead>
                    <tr
                        class="border-b border-border text-left text-sm text-muted-foreground"
                    >
                        <th scope="col" class="px-4 py-3 font-medium">Date</th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            What for
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">Home</th>
                        <th
                            scope="col"
                            class="px-4 py-3 text-right font-medium"
                        >
                            Amount
                        </th>
                        <th scope="col" class="px-4 py-3 font-medium">
                            <span class="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="row in expenses.data"
                        :key="row.id"
                        class="border-b border-border/60 align-top last:border-0"
                    >
                        <td class="px-4 py-3 whitespace-nowrap">
                            <template v-if="row.paid_on">{{
                                date(row.paid_on, 'day')
                            }}</template>
                            <span v-else class="font-medium text-warn">
                                Not paid<template v-if="row.due_on"
                                    ><br />due
                                    {{ date(row.due_on, 'day') }}</template
                                >
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <span class="block font-medium">{{
                                row.description
                            }}</span>
                            <span class="block text-sm text-muted-foreground">
                                {{
                                    [row.categoryLabel, row.supplier]
                                        .filter(Boolean)
                                        .join(', ')
                                }}
                            </span>
                            <span
                                v-if="row.issue || row.receipts.length"
                                class="mt-1 flex flex-wrap gap-x-4 text-sm"
                            >
                                <Link
                                    v-if="row.issue"
                                    :href="row.issue.url"
                                    class="text-primary underline underline-offset-4"
                                    >{{ row.issue.reference }}</Link
                                >
                                <a
                                    v-for="receipt in row.receipts"
                                    :key="receipt.id"
                                    :href="receipt.url"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 text-primary underline underline-offset-4"
                                >
                                    <Paperclip
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    Receipt
                                </a>
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            {{ row.property ?? 'Shared' }}
                        </td>
                        <td
                            class="tabular px-4 py-3 text-right font-semibold whitespace-nowrap"
                        >
                            {{ row.amountLabel }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-1">
                                <Button
                                    v-if="!row.paid_on"
                                    variant="ghost"
                                    size="sm"
                                    class="min-h-9"
                                    @click="markPaid(row)"
                                >
                                    <CircleCheck /> Paid today
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="min-h-9"
                                    :aria-label="`Change ${row.description}`"
                                    @click="startEditing(row)"
                                >
                                    <Pencil />
                                </Button>
                                <ConfirmButton
                                    :href="destroy.url(row.id)"
                                    method="delete"
                                    :title="`Delete ${row.description}?`"
                                    description="Its receipt is deleted too."
                                    confirm-label="Delete it"
                                    variant="ghost"
                                    size="sm"
                                    danger
                                    label="Delete"
                                />
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState
            v-else
            :icon="Receipt"
            title="No costs here"
            description="Add repairs, bills, insurance and fees as you pay them. It makes the tax return much quicker."
        />

        <Pagination
            :links="expenses.links"
            :from="expenses.from"
            :to="expenses.to"
            :total="expenses.total"
        />
    </div>

    <Dialog v-model:open="open">
        <DialogContent class="max-h-[92svh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="text-xl">{{
                    editing ? 'Change this cost' : 'Add a cost'
                }}</DialogTitle>
                <DialogDescription class="text-base"
                    >Add the receipt if you have it. A photo is
                    fine.</DialogDescription
                >
            </DialogHeader>
            <form id="expense-form" class="space-y-4" @submit.prevent="submit">
                <FormText
                    v-model="form.description"
                    label="What was it for?"
                    :maxlength="200"
                    :error="form.errors.description"
                />
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormMoney
                        v-model="form.amount"
                        label="Amount"
                        :error="form.errors.amount"
                    />
                    <FormSelect
                        v-model="form.category"
                        label="Type of cost"
                        :options="categories"
                        placeholder="Choose one"
                        :error="form.errors.category"
                    />
                </div>
                <ChoiceGroup
                    v-model="form.paid"
                    legend="Has it been paid?"
                    :options="[
                        { value: 'yes', label: 'Yes, paid' },
                        { value: 'no', label: 'Not yet' },
                    ]"
                />
                <FormText
                    v-if="form.paid === 'yes'"
                    v-model="form.paid_on"
                    label="Date paid"
                    type="date"
                    :max="today()"
                    :error="form.errors.paid_on"
                />
                <FormText
                    v-else
                    v-model="form.due_on"
                    label="Due on"
                    type="date"
                    optional
                    :error="form.errors.due_on"
                />
                <FormSelect
                    v-model="form.property_id"
                    label="Which home?"
                    :options="homeOptions"
                    placeholder="Shared, not for one home"
                    :error="form.errors.property_id"
                />
                <FormSelect
                    v-model="form.contact_id"
                    label="Who was paid?"
                    :options="
                        contacts.map((c) => ({
                            value: c.id,
                            label: c.trade ? `${c.name} (${c.trade})` : c.name,
                        }))
                    "
                    placeholder="Someone not in your contacts"
                />
                <FormText
                    v-if="!form.contact_id"
                    v-model="form.supplier"
                    label="Their name"
                    optional
                    :maxlength="120"
                    :error="form.errors.supplier"
                />
                <div class="space-y-1.5">
                    <label for="receipt" class="font-medium"
                        >Receipt
                        <span class="font-normal text-muted-foreground"
                            >(optional)</span
                        ></label
                    >
                    <input
                        id="receipt"
                        type="file"
                        accept=".pdf,image/*"
                        class="block w-full text-sm file:mr-3 file:min-h-10 file:rounded-lg file:border file:border-border file:bg-background file:px-4 file:font-medium"
                        @change="
                            form.receipt =
                                ($event.target as HTMLInputElement)
                                    .files?.[0] ?? null
                        "
                    />
                    <p
                        v-if="form.errors.receipt"
                        class="text-sm font-medium text-destructive"
                    >
                        {{ form.errors.receipt }}
                    </p>
                </div>
            </form>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" class="min-h-11">Cancel</Button>
                </DialogClose>
                <Button
                    type="submit"
                    form="expense-form"
                    class="min-h-11"
                    :disabled="form.processing"
                >
                    {{ editing ? 'Save changes' : 'Save cost' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
