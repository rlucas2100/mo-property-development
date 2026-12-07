<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CircleCheck, Clock, CreditCard, Lock } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { checkout } from '@/routes/pay';

const props = defineProps<{
    payment: {
        uuid: string;
        description: string;
        amount: string;
        status: string;
        payer: string | null;
        place: string | null;
        paidAt: string | null;
    };
    returned: boolean;
}>();

const busy = ref(false);
let timer: ReturnType<typeof setInterval> | undefined;
let checks = 0;

function pay(): void {
    router.post(
        checkout.url(props.payment.uuid),
        {},
        {
            onStart: () => (busy.value = true),
            onFinish: () => (busy.value = false),
        },
    );
}

// Back from Stripe: the payment is confirmed by Stripe directly, so check every few seconds.
onMounted(() => {
    if (props.returned && props.payment.status === 'open') {
        timer = setInterval(() => {
            checks += 1;

            if (props.payment.status !== 'open' || checks > 20) {
                clearInterval(timer);

                return;
            }

            router.reload({ only: ['payment'] });
        }, 4000);
    }
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <Head title="Make a payment" />

    <div class="mx-auto max-w-lg px-4 pt-14 sm:px-6 lg:pt-20">
        <div
            class="rounded-2xl border border-border bg-card p-7 shadow-[0_18px_50px_-30px_rgb(42_14_58/0.45)]"
        >
            <template v-if="payment.status === 'paid'">
                <CircleCheck class="size-12 text-good" aria-hidden="true" />
                <h1
                    class="mt-4 font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
                >
                    Paid, thank you<template v-if="payment.payer"
                        >, {{ payment.payer }}</template
                    >
                </h1>
                <p class="mt-3 text-lg">
                    We received {{ payment.amount }} for {{ payment.description
                    }}<template v-if="payment.paidAt">
                        on {{ payment.paidAt }}</template
                    >.
                </p>
            </template>

            <template v-else-if="returned && payment.status === 'open'">
                <Clock class="size-12 text-gold-600" aria-hidden="true" />
                <h1
                    class="mt-4 font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
                >
                    Checking your payment
                </h1>
                <p class="mt-3 text-lg" role="status">
                    Thanks. We're waiting for the card company to confirm it.
                    This usually takes a few seconds, and this page will update
                    by itself.
                </p>
            </template>

            <template v-else-if="payment.status === 'open'">
                <h1
                    class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
                >
                    Pay {{ payment.amount }}
                </h1>
                <p class="mt-3 text-lg">
                    For {{ payment.description
                    }}<template v-if="payment.place"
                        >, {{ payment.place }}</template
                    >.
                </p>
                <Button
                    class="mt-7 min-h-12 w-full text-base"
                    :disabled="busy"
                    @click="pay"
                >
                    <CreditCard />
                    {{ busy ? 'Opening the payment page' : 'Pay by card' }}
                </Button>
                <p
                    class="mt-4 flex items-start gap-2 text-sm text-muted-foreground"
                >
                    <Lock class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    You'll type your card details on Stripe's secure page. We
                    never see your card number.
                </p>
            </template>

            <template v-else>
                <h1
                    class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
                >
                    This payment link has closed
                </h1>
                <p class="mt-3 text-lg">
                    It may have been cancelled or replaced. Please get in touch
                    if you think this is a mistake.
                </p>
            </template>
        </div>
    </div>
</template>
