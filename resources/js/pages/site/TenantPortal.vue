<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Camera, Flame, MessageSquareText, Wrench, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import { Button } from '@/components/ui/button';
import { date, money } from '@/lib/format';
import { message as sendMessage, report } from '@/routes/tenant/portal';
import type { Image, Option } from '@/types';

type Issue = {
    id: number;
    reference: string;
    kind: 'repair' | 'complaint';
    title: string;
    category: string;
    status: string;
    statusLabel: string;
    open: boolean;
    reportedAt: string;
    scheduledFor: string | null;
    photos: Image[];
    updates: { id: number; body: string; at: string }[];
};

const props = defineProps<{
    token: string;
    tenant: { firstName: string };
    home: {
        place: string;
        name: string;
        hasGas: boolean;
        endsOn: string | null;
    };
    issues: Issue[];
    rent: {
        amount: string;
        frequency: string;
        balance: number;
        balanceLabel: string;
        credit: string | null;
        nextDue: { date: string; amount: number } | null;
    };
    bankNote: string | null;
    repairCategories: Option[];
    complaintCategories: Option[];
}>();

const page = usePage();
const emergency = computed(() => page.props.site?.emergency);
const reportForm = useForm({
    kind: 'repair' as 'repair' | 'complaint',
    category: null as string | null,
    title: '',
    description: '',
    location: '',
    access_notes: '',
    photos: [] as File[],
});
const messageForm = useForm({ body: '' });
const previews = ref<{ name: string; url: string }[]>([]);
const reportBox = ref<HTMLElement | null>(null);
const messageBox = ref<HTMLElement | null>(null);

const categories = computed(() =>
    reportForm.kind === 'complaint'
        ? props.complaintCategories
        : props.repairCategories,
);
const frequency = computed(
    () =>
        ({
            monthly: 'a month',
            weekly: 'a week',
            four_weekly: 'every four weeks',
        })[props.rent.frequency] ?? props.rent.frequency,
);

function pickPhotos(event: Event): void {
    const files = Array.from(
        (event.target as HTMLInputElement).files ?? [],
    ).slice(0, 4 - reportForm.photos.length);
    reportForm.photos.push(...files);
    previews.value.push(
        ...files.map((file) => ({
            name: file.name,
            url: URL.createObjectURL(file),
        })),
    );
    (event.target as HTMLInputElement).value = '';
}

function removePhoto(index: number): void {
    URL.revokeObjectURL(previews.value[index].url);
    reportForm.photos.splice(index, 1);
    previews.value.splice(index, 1);
}

function submitReport(): void {
    reportForm.post(report.url(props.token), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            previews.value.forEach((preview) =>
                URL.revokeObjectURL(preview.url),
            );
            previews.value = [];
            reportForm.reset();
        },
    });
}

function submitMessage(): void {
    messageForm.post(sendMessage.url(props.token), {
        preserveScroll: true,
        onSuccess: () => messageForm.reset(),
    });
}

function goTo(target: HTMLElement | null): void {
    target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    target
        ?.querySelector<HTMLElement>('input, textarea, select')
        ?.focus({ preventScroll: true });
}
</script>

<template>
    <Head title="Your home" />

    <div class="mx-auto max-w-3xl px-4 pt-10 sm:px-6 lg:pt-14">
        <h1
            class="font-display text-[2.75rem] leading-tight font-semibold text-tyrian-800 sm:text-[3.25rem] dark:text-white"
        >
            Hello {{ tenant.firstName }}
        </h1>
        <p class="mt-2 text-lg text-muted-foreground">{{ home.place }}</p>

        <div class="mt-8 grid gap-3 sm:grid-cols-2">
            <Button
                class="min-h-14 justify-start gap-3 px-5 text-base"
                @click="goTo(reportBox)"
            >
                <Wrench class="size-5" /> Report a repair or problem
            </Button>
            <Button
                variant="outline"
                class="min-h-14 justify-start gap-3 px-5 text-base"
                @click="goTo(messageBox)"
            >
                <MessageSquareText class="size-5" /> Send us a message
            </Button>
        </div>

        <div
            v-if="emergency"
            class="mt-6 flex gap-3 rounded-2xl border border-bad/30 bg-bad-soft/60 p-5"
            role="note"
        >
            <Flame class="mt-0.5 size-6 shrink-0 text-bad" aria-hidden="true" />
            <p>
                <strong class="block">In an emergency</strong>
                {{ emergency }} For other urgent problems, report them below and
                say plainly what's wrong, for example "no heating" or "water
                coming through the ceiling". We'll spot it and treat it as an
                emergency.
            </p>
        </div>

        <section
            aria-labelledby="rent-title"
            class="mt-10 rounded-2xl border border-border bg-card p-6"
        >
            <h2 id="rent-title" class="text-xl font-semibold">Your rent</h2>
            <p class="mt-2 text-lg">
                <span class="font-semibold">{{ rent.amount }}</span>
                {{ frequency }}
            </p>
            <p
                v-if="rent.balance > 0"
                class="mt-3 rounded-lg bg-warn-soft px-4 py-3 font-medium text-warn"
            >
                {{ rent.balanceLabel }} is due. If this looks wrong, or you're
                struggling, please send us a message.
            </p>
            <p v-else-if="rent.credit" class="mt-3 font-medium text-good">
                You're {{ rent.credit }} in credit.
            </p>
            <p v-else class="mt-3 font-medium text-good">
                All paid up. Thank you.
            </p>
            <p v-if="rent.nextDue" class="mt-2 text-muted-foreground">
                Next payment: {{ money(rent.nextDue.amount) }} on
                {{ date(rent.nextDue.date, 'weekday') }}
            </p>
            <p v-if="bankNote" class="mt-3 text-sm text-muted-foreground">
                {{ bankNote }}
            </p>
            <p v-if="home.endsOn" class="mt-3 text-sm text-muted-foreground">
                Your tenancy agreement runs until {{ home.endsOn }}.
            </p>
        </section>

        <section
            v-if="issues.length"
            aria-labelledby="issues-title"
            class="mt-10"
        >
            <h2 id="issues-title" class="text-xl font-semibold">
                Your repairs and complaints
            </h2>
            <ul class="mt-4 space-y-4">
                <li
                    v-for="issue in issues"
                    :key="issue.id"
                    class="rounded-2xl border border-border bg-card p-5"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-2"
                    >
                        <div>
                            <p class="text-lg font-semibold">
                                {{ issue.title }}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{ issue.category }}, reported
                                {{ date(issue.reportedAt, 'long') }} (reference
                                {{ issue.reference }})
                            </p>
                        </div>
                        <StatusBadge
                            :label="issue.statusLabel"
                            :status="issue.status"
                        />
                    </div>
                    <p
                        v-if="issue.scheduledFor"
                        class="mt-3 rounded-lg bg-tyrian-50 px-4 py-2 font-medium text-tyrian-800 dark:bg-tyrian-900 dark:text-tyrian-100"
                    >
                        Someone is coming on
                        {{ date(issue.scheduledFor, 'dateTime') }}
                    </p>
                    <ol
                        v-if="issue.updates.length"
                        class="mt-4 space-y-3 border-l-2 border-gold-300 pl-4"
                    >
                        <li v-for="update in issue.updates" :key="update.id">
                            <p class="text-sm text-muted-foreground">
                                {{ date(update.at, 'dateTime') }}
                            </p>
                            <p>{{ update.body }}</p>
                        </li>
                    </ol>
                    <ul
                        v-if="issue.photos.length"
                        class="mt-4 flex flex-wrap gap-2"
                        aria-label="Your photos"
                    >
                        <li v-for="photo in issue.photos" :key="photo.id">
                            <img
                                :src="photo.src"
                                :alt="photo.alt"
                                class="size-20 rounded-lg object-cover"
                                loading="lazy"
                            />
                        </li>
                    </ul>
                </li>
            </ul>
        </section>

        <section
            ref="reportBox"
            aria-labelledby="report-title"
            class="mt-10 scroll-mt-24 rounded-2xl border border-border bg-card p-6"
        >
            <h2 id="report-title" class="text-xl font-semibold">
                Report a repair or problem
            </h2>
            <form class="mt-5 space-y-5" @submit.prevent="submitReport">
                <ChoiceGroup
                    v-model="reportForm.kind"
                    legend="Is it a repair or a complaint?"
                    :options="[
                        { value: 'repair', label: 'Something needs fixing' },
                        { value: 'complaint', label: 'A complaint' },
                    ]"
                />
                <FormSelect
                    v-model="reportForm.category"
                    label="What is it about?"
                    :options="categories"
                    placeholder="Choose one"
                    :error="reportForm.errors.category"
                />
                <FormText
                    v-model="reportForm.title"
                    label="In a few words, what's wrong?"
                    placeholder="For example: kitchen tap is dripping"
                    :maxlength="200"
                    :error="reportForm.errors.title"
                />
                <FormTextarea
                    v-model="reportForm.description"
                    label="Tell us a bit more"
                    hint="When did it start? Is it getting worse? Has anything been tried?"
                    :rows="5"
                    :maxlength="5000"
                    :error="reportForm.errors.description"
                />
                <FormText
                    v-model="reportForm.location"
                    label="Where is it?"
                    placeholder="For example: bathroom, under the sink"
                    optional
                    :maxlength="120"
                    :error="reportForm.errors.location"
                />
                <FormTextarea
                    v-model="reportForm.access_notes"
                    label="Can someone come in if you're out?"
                    hint="Tell us the best times, or anything we should know, like a pet."
                    optional
                    :rows="2"
                    :maxlength="1000"
                    :error="reportForm.errors.access_notes"
                />
                <div class="space-y-2">
                    <p class="font-medium">
                        Photos
                        <span class="font-normal text-muted-foreground"
                            >(optional, up to 4)</span
                        >
                    </p>
                    <ul v-if="previews.length" class="flex flex-wrap gap-3">
                        <li
                            v-for="(preview, index) in previews"
                            :key="preview.url"
                            class="relative"
                        >
                            <img
                                :src="preview.url"
                                :alt="`Photo ${index + 1}: ${preview.name}`"
                                class="size-24 rounded-lg object-cover"
                            />
                            <button
                                type="button"
                                class="absolute -top-2 -right-2 flex size-8 items-center justify-center rounded-full bg-ink text-white"
                                :aria-label="`Remove photo ${index + 1}`"
                                @click="removePhoto(index)"
                            >
                                <X class="size-4" />
                            </button>
                        </li>
                    </ul>
                    <label
                        v-if="reportForm.photos.length < 4"
                        class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-border bg-background px-4 font-medium hover:border-tyrian-400 has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-ring"
                    >
                        <Camera class="size-5" aria-hidden="true" />
                        Add photos
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            class="sr-only"
                            @change="pickPhotos"
                        />
                    </label>
                    <p
                        v-for="(error, key) in reportForm.errors"
                        v-show="String(key).startsWith('photos')"
                        :key="key"
                        class="text-sm font-medium text-destructive"
                    >
                        {{ error }}
                    </p>
                </div>
                <Button
                    type="submit"
                    class="min-h-12 px-6 text-base"
                    :disabled="reportForm.processing"
                >
                    {{ reportForm.processing ? 'Sending' : 'Send the report' }}
                </Button>
            </form>
        </section>

        <section
            ref="messageBox"
            aria-labelledby="message-title"
            class="mt-10 scroll-mt-24 rounded-2xl border border-border bg-card p-6"
        >
            <h2 id="message-title" class="text-xl font-semibold">
                Send us a message
            </h2>
            <form class="mt-5 space-y-5" @submit.prevent="submitMessage">
                <FormTextarea
                    v-model="messageForm.body"
                    label="Your message"
                    :rows="6"
                    :maxlength="5000"
                    :error="messageForm.errors.body"
                />
                <Button
                    type="submit"
                    class="min-h-12 px-6 text-base"
                    :disabled="messageForm.processing"
                >
                    {{ messageForm.processing ? 'Sending' : 'Send message' }}
                </Button>
            </form>
        </section>
    </div>
</template>
