<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { PoundSterling } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FormMoney from '@/components/admin/form/FormMoney.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { today } from '@/lib/format';
import { store } from '@/routes/admin/payments';
import type { Option, TenancyOption } from '@/types';

const props = withDefaults(
    defineProps<{
        tenancies?: TenancyOption[];
        bookings?: { id: number; label: string }[];
        methods: Option[];
        /** Fix the payment to one tenancy (the tenancy page) or one short stay (the booking page). */
        tenancyId?: number | null;
        bookingId?: number | null;
        /** Fill in the amount, in pounds. */
        amount?: string;
        label?: string;
        variant?: 'default' | 'outline' | 'ghost';
        size?: 'default' | 'sm';
    }>(),
    {
        tenancies: () => [],
        bookings: () => [],
        tenancyId: null,
        bookingId: null,
        amount: '',
        label: 'Record a payment',
        variant: 'default',
        size: 'default',
    },
);

const open = ref(false);
const form = useForm({
    payer: props.tenancyId
        ? `t${props.tenancyId}`
        : props.bookingId
          ? `b${props.bookingId}`
          : '',
    amount: props.amount,
    paid_on: today(),
    method: 'bank',
    reference: '',
    note: '',
});

const payers = computed(() => [
    ...props.tenancies.map((t) => ({ value: `t${t.id}`, label: t.label })),
    ...props.bookings.map((b) => ({
        value: `b${b.id}`,
        label: `Short stay: ${b.label}`,
    })),
]);

/* The server checks tenancy_id and booking_id; this form has one "who paid" box for both. */
const payerError = computed(() => {
    const errors = form.errors as Record<string, string | undefined>;

    return errors.tenancy_id ?? errors.booking_id ?? null;
});

watch(open, (isOpen) => {
    if (isOpen) {
        form.clearErrors();
        form.amount = props.amount;
    }
});

function submit(): void {
    form.transform((data) => ({
        tenancy_id: data.payer.startsWith('t')
            ? Number(data.payer.slice(1))
            : null,
        booking_id: data.payer.startsWith('b')
            ? Number(data.payer.slice(1))
            : null,
        amount: data.amount,
        paid_on: data.paid_on,
        method: data.method,
        reference: data.reference || null,
        note: data.note || null,
    })).post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button :variant="variant" :size="size" class="min-h-10">
                <PoundSterling /> {{ label }}
            </Button>
        </DialogTrigger>
        <DialogContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="text-xl">Record a payment</DialogTitle>
                <DialogDescription class="text-base">
                    Money that has arrived in the bank, or cash you've been
                    given.
                </DialogDescription>
            </DialogHeader>
            <form
                id="record-payment"
                class="space-y-4"
                @submit.prevent="submit"
            >
                <FormSelect
                    v-if="!tenancyId && !bookingId"
                    v-model="form.payer"
                    label="Who paid?"
                    :options="payers"
                    placeholder="Choose a tenant or a stay"
                    :error="payerError"
                />
                <div class="grid gap-4 sm:grid-cols-2">
                    <FormMoney
                        v-model="form.amount"
                        label="Amount"
                        :error="form.errors.amount"
                    />
                    <FormText
                        v-model="form.paid_on"
                        label="Date it arrived"
                        type="date"
                        :max="today()"
                        :error="form.errors.paid_on"
                    />
                </div>
                <FormSelect
                    v-model="form.method"
                    label="How was it paid?"
                    :options="methods"
                    :error="form.errors.method"
                />
                <FormText
                    v-model="form.reference"
                    label="Bank reference"
                    optional
                    :maxlength="120"
                    :error="form.errors.reference"
                />
                <FormText
                    v-model="form.note"
                    label="Note"
                    optional
                    :maxlength="255"
                    :error="form.errors.note"
                />
            </form>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" class="min-h-11">Cancel</Button>
                </DialogClose>
                <Button
                    type="submit"
                    form="record-payment"
                    class="min-h-11"
                    :disabled="form.processing"
                >
                    Save payment
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
