<script setup lang="ts">
/*
| For landlords: letting and looking after other people's homes for a fee.
| Until the fees and the redress scheme are filled in (Admin > Settings), the
| page asks landlords to register their interest instead of offering a service:
| an agent must publish its fees and belong to a redress scheme first.
*/
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronDown, CircleCheck, ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';
import PlaceholderArt from '@/components/site/PlaceholderArt.vue';
import { Button } from '@/components/ui/button';
import { track } from '@/lib/statistics';
import { privacy } from '@/routes';
import { store } from '@/routes/enquiries';
import type { Option } from '@/types';

const props = defineProps<{
    open: boolean;
    fees: { what: string; cost: string | null }[];
    redress: string | null;
    cmp: string | null;
    cmpUrl: string | null;
    homes: number;
    options: {
        services: Option[];
        propertyTypes: Option[];
        situations: Option[];
    };
    started: string;
}>();

const services = [
    {
        title: 'Find a tenant',
        body: 'We advertise your home, show people round, check references and the right to rent, and set up the tenancy. Then you take over.',
    },
    {
        title: 'Find a tenant and collect the rent',
        body: "All of that, then we collect the rent each month, chase it if it's late, and send you a clear statement.",
    },
    {
        title: 'Full management',
        body: 'We look after everything: the rent, repairs, safety certificates and inspections. Your tenants can report problems online, day or night.',
    },
    {
        title: 'Short stays',
        body: 'Furnished homes let by the night or the week, with bookings, cleaning and changeovers looked after.',
    },
];

const reasons = computed(() => [
    {
        title: "We're landlords too",
        body: `We let and look after ${props.homes > 1 ? `${props.homes} homes of our own` : 'our own homes'}, so we know what matters to owners and to tenants.`,
    },
    {
        title: 'Repairs reported online',
        body: 'Tenants report problems at any time, with photos. Emergencies come first.',
    },
    {
        title: 'Safety checks on time',
        body: 'We keep track of the gas, electrical and energy certificates, and remind you before they run out.',
    },
    {
        title: 'Plain English, no surprises',
        body: 'Clear monthly statements, and every fee written down before you agree to anything.',
    },
    {
        title: 'Up to date with the law',
        body: "We follow the changes from the Renters' Rights Act and explain what they mean for your home.",
    },
]);

const steps = [
    {
        title: 'Tell us about your home',
        body: "Use the form below. It takes two minutes, and there's no obligation.",
    },
    {
        title: 'We come and see it',
        body: 'We suggest a rent based on similar homes nearby, and check which certificates it needs.',
    },
    {
        title: 'You get everything in writing',
        body: 'Our terms and every fee, including VAT, before you agree to anything.',
    },
    {
        title: 'We find your tenant',
        body: 'We advertise, show people round and check references. Then we look after your home as agreed.',
    },
];

const questions = computed(() => [
    {
        q: 'Which areas do you cover?',
        a: 'London and Surrey, close to the homes we already look after. If your home is further away, ask anyway.',
    },
    {
        q: 'What does my home need before it can be let?',
        a: "In England: a gas safety certificate every year if there's gas, an electrical safety report at least every 5 years, and an energy performance certificate (EPC) rated E or better. You also need a smoke alarm on every floor, and a carbon monoxide alarm in any room with a boiler, fire or stove that burns fuel (gas cookers don't count). We can arrange all of these.",
    },
    {
        q: "What changed with the Renters' Rights Act?",
        a: "Since 1 May 2026, tenancies in England roll on month to month with no end date, and a landlord needs a legal reason to end one. Rent can go up once a year, with two months' notice. Every advert must show a fixed rent, and nobody can be turned away for having children or receiving benefits. We'll explain what it means for your home.",
    },
    {
        q: 'Do tenants pay any fees?',
        a: "No. Since 2019, landlords and agents in England can't charge tenants for things like viewings, references or contracts. Tenants pay the rent, a deposit (usually no more than five weeks' rent) and sometimes a holding deposit of no more than a week's rent.",
    },
    {
        q: 'Can I let my home for short stays?',
        a: 'Often, yes, if your lease, mortgage and insurance allow it. In London, a whole home can be let for short stays for up to 90 nights a year without planning permission.',
    },
    ...(props.redress
        ? [
              {
                  q: "What if I'm not happy with your service?",
                  a: `Tell us first and we'll try to put it right. If we can't, you can complain to ${props.redress}, free of charge.`,
              },
          ]
        : []),
]);

const spoken = computed(() =>
    [
        'Letting and management for landlords.',
        'We let and look after our own homes in London and Surrey. We can find a tenant for yours, collect the rent, or take care of everything for you.',
        props.open
            ? ''
            : "We're getting ready to take on homes for other landlords. Tell us about yours now and we'll be in touch when we're ready.",
        'What we can do for you.',
        ...services.map((s) => `${s.title}. ${s.body}`),
        'How it works.',
        ...steps.map((s, i) => `${i + 1}. ${s.title}. ${s.body}`),
        ...questions.value.map((item) => `${item.q} ${item.a}`),
    ]
        .filter(Boolean)
        .join('\n\n'),
);

const bedroomChoices = [
    { value: '1', label: '1 bedroom' },
    { value: '2', label: '2 bedrooms' },
    { value: '3', label: '3 bedrooms' },
    { value: '4', label: '4 bedrooms' },
    { value: '5', label: '5 bedrooms' },
    { value: '6', label: '6 or more' },
];

const form = useForm({
    type: 'landlord',
    name: '',
    email: '',
    phone: '',
    message: '',
    details: {
        service: '',
        area: '',
        property_type: null as string | null,
        bedrooms: null as string | null,
        situation: null as string | null,
        homes: 1 as number | null,
    },
    website: '',
    started: props.started,
});

const error = (key: string) =>
    (form.errors as Record<string, string | undefined>)[key];
const firstError = computed(() => Object.values(form.errors)[0] ?? null);

let started = false;
function onFirstInput(): void {
    if (!started) {
        started = true;
        track('enquiry_start');
    }
}

function submit(): void {
    form.transform((data) => ({
        ...data,
        details: {
            service: data.details.service || null,
            area: data.details.area.trim() || null,
            property_type: data.details.property_type || null,
            bedrooms:
                data.details.property_type === 'studio' ||
                !data.details.bedrooms
                    ? null
                    : Number(data.details.bedrooms),
            situation: data.details.situation || null,
            homes: data.details.homes || 1,
        },
    })).post(store.url(), { preserveScroll: true });
}
</script>

<template>
    <Head title="For landlords" />

    <section class="dye-band overflow-hidden" aria-labelledby="landlords-title">
        <div
            class="relative z-10 mx-auto grid max-w-7xl items-center gap-10 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-[3fr_2fr] lg:gap-14 lg:px-8 lg:py-24"
        >
            <div>
                <p
                    class="text-sm font-semibold tracking-[0.14em] text-gold-200 uppercase"
                >
                    For landlords
                </p>
                <h1
                    id="landlords-title"
                    class="mt-4 font-display text-[2.9rem] leading-[1.04] font-medium tracking-tight text-balance sm:text-[3.9rem] lg:text-[4.4rem]"
                >
                    Let your home with people who let their own
                </h1>
                <p
                    class="mt-6 max-w-2xl text-lg leading-relaxed text-tyrian-100 sm:text-xl"
                >
                    We let and look after our own homes in London and Surrey. We
                    can find a tenant for yours, collect the rent, or take care
                    of everything for you.
                </p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <Button
                        as-child
                        class="min-h-12 bg-gold-400 px-6 text-base text-tyrian-950 hover:bg-gold-300"
                    >
                        <a href="#your-home">Tell us about your home</a>
                    </Button>
                    <Button
                        as-child
                        variant="outline"
                        class="min-h-12 border-white/40 bg-transparent px-6 text-base text-white hover:bg-white/10 hover:text-white"
                    >
                        <a href="#how-it-works">How it works</a>
                    </Button>
                </div>
                <p
                    v-if="!open"
                    class="mt-8 max-w-2xl rounded-xl border border-white/20 bg-white/5 px-5 py-4 text-tyrian-50"
                >
                    We're getting ready to take on homes for other landlords.
                    Tell us about yours now and we'll be in touch when we're
                    ready. There's no obligation.
                </p>
            </div>
            <div
                class="aspect-[4/3] overflow-hidden rounded-2xl shadow-2xl ring-1 shadow-black/30 ring-gold-300/25"
            >
                <PlaceholderArt kind="shopfront" />
            </div>
        </div>
    </section>

    <section
        aria-labelledby="services-title"
        class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8"
    >
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2
                    id="services-title"
                    class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
                >
                    What we can do for you
                </h2>
                <p class="mt-2 max-w-2xl text-lg text-muted-foreground">
                    Choose as much or as little help as you like.
                </p>
            </div>
            <ReadAloudButton :text="spoken" label="Read this page aloud" />
        </div>
        <ul class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <li
                v-for="service in services"
                :key="service.title"
                class="flex flex-col rounded-2xl border border-border bg-card p-6"
            >
                <span
                    class="h-1 w-10 rounded-full bg-gold-400"
                    aria-hidden="true"
                />
                <h3 class="mt-5 text-xl font-semibold">{{ service.title }}</h3>
                <p class="mt-2 text-muted-foreground">{{ service.body }}</p>
            </li>
        </ul>
    </section>

    <section
        aria-labelledby="why-title"
        class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8"
    >
        <div class="grid gap-10 lg:grid-cols-[2fr_3fr] lg:gap-16">
            <div>
                <h2
                    id="why-title"
                    class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
                >
                    Why let your home with us
                </h2>
                <div
                    class="mt-6 hidden aspect-[4/3] overflow-hidden rounded-2xl lg:block"
                >
                    <PlaceholderArt kind="mansion" />
                </div>
            </div>
            <dl class="divide-y divide-border border-y border-border">
                <div v-for="reason in reasons" :key="reason.title" class="py-6">
                    <dt class="text-xl font-semibold">{{ reason.title }}</dt>
                    <dd class="mt-2 max-w-xl text-muted-foreground">
                        {{ reason.body }}
                    </dd>
                </div>
            </dl>
        </div>
    </section>

    <section
        id="how-it-works"
        aria-labelledby="how-title"
        class="mx-auto max-w-7xl scroll-mt-24 px-4 pt-24 sm:px-6 lg:px-8"
    >
        <h2
            id="how-title"
            class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
        >
            How it works
        </h2>
        <ol class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <li
                v-for="(step, i) in steps"
                :key="step.title"
                class="rounded-2xl bg-tyrian-50 p-6 dark:bg-tyrian-950"
            >
                <span
                    class="flex size-11 items-center justify-center rounded-full bg-tyrian-800 font-display text-xl font-semibold text-gold-200"
                    aria-hidden="true"
                    >{{ i + 1 }}</span
                >
                <h3 class="mt-4 text-xl font-semibold">{{ step.title }}</h3>
                <p class="mt-2 text-muted-foreground">{{ step.body }}</p>
            </li>
        </ol>
    </section>

    <section
        id="fees"
        aria-labelledby="fees-title"
        class="mx-auto max-w-7xl scroll-mt-24 px-4 pt-24 sm:px-6 lg:px-8"
    >
        <div class="grid gap-10 lg:grid-cols-[2fr_3fr] lg:gap-16">
            <div>
                <h2
                    id="fees-title"
                    class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
                >
                    Our fees
                </h2>
                <p class="mt-3 text-lg text-muted-foreground">
                    Every fee is shown including VAT, so there are no surprises.
                </p>
            </div>
            <div>
                <table v-if="fees.length" class="w-full text-left text-lg">
                    <caption class="sr-only">
                        Our fees for landlords, including VAT
                    </caption>
                    <thead>
                        <tr
                            class="border-b-2 border-tyrian-200 text-base dark:border-tyrian-800"
                        >
                            <th scope="col" class="py-3 pr-4 font-semibold">
                                What it's for
                            </th>
                            <th scope="col" class="py-3 font-semibold">
                                Fee, including VAT
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="(fee, i) in fees" :key="i">
                            <td
                                class="py-4 pr-4 align-top"
                                :colspan="fee.cost ? 1 : 2"
                            >
                                {{ fee.what }}
                            </td>
                            <td
                                v-if="fee.cost"
                                class="py-4 align-top font-medium"
                            >
                                {{ fee.cost }}
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p
                    v-else
                    class="rounded-2xl border border-border bg-card p-6 text-lg"
                >
                    We'll publish all our fees here, including VAT, before we
                    take on any home.
                </p>

                <ul class="mt-6 space-y-4">
                    <li v-if="redress" class="flex gap-3">
                        <CircleCheck
                            class="mt-1 size-5 shrink-0 text-good"
                            aria-hidden="true"
                        />
                        <span>
                            <strong class="font-semibold"
                                >Redress scheme:</strong
                            >
                            {{ redress }}. If we can't put a problem right, you
                            can complain to the scheme, free of charge.
                        </span>
                    </li>
                    <li v-if="cmp" class="flex gap-3">
                        <CircleCheck
                            class="mt-1 size-5 shrink-0 text-good"
                            aria-hidden="true"
                        />
                        <span>
                            <strong class="font-semibold"
                                >Client money protection:</strong
                            >
                            {{ cmp }}.
                            <a
                                v-if="cmpUrl"
                                :href="cmpUrl"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-1 font-medium text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                                >See our certificate<ExternalLink
                                    class="size-4"
                                    aria-hidden="true"
                                /><span class="sr-only">
                                    (opens in a new tab)</span
                                ></a
                            >
                        </span>
                    </li>
                    <li v-if="!redress" class="text-muted-foreground">
                        Before we take on any home, we'll join a
                        government-approved redress scheme, and protect any
                        money we hold for you with a client money protection
                        scheme.
                    </li>
                </ul>
            </div>
        </div>
    </section>

    <section
        aria-labelledby="questions-title"
        class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8"
    >
        <div class="grid gap-8 lg:grid-cols-[2fr_3fr] lg:gap-16">
            <h2
                id="questions-title"
                class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
            >
                Questions landlords ask
            </h2>
            <div class="space-y-3">
                <details
                    v-for="item in questions"
                    :key="item.q"
                    class="group rounded-xl border border-border bg-card open:border-tyrian-300 dark:open:border-tyrian-700"
                >
                    <summary
                        class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 rounded-xl px-5 py-4 text-lg font-semibold focus-visible:ring-[3px] focus-visible:ring-ring/40 focus-visible:outline-none [&::-webkit-details-marker]:hidden"
                    >
                        {{ item.q }}
                        <ChevronDown
                            class="size-5 shrink-0 text-tyrian-600 transition-transform group-open:rotate-180 dark:text-tyrian-300"
                            aria-hidden="true"
                        />
                    </summary>
                    <p class="px-5 pb-5 text-[1.05rem] leading-relaxed">
                        {{ item.a }}
                    </p>
                </details>
            </div>
        </div>
    </section>

    <section
        id="your-home"
        aria-labelledby="form-title"
        class="mx-auto max-w-7xl scroll-mt-24 px-4 pt-24 sm:px-6 lg:px-8"
    >
        <div class="grid gap-10 lg:grid-cols-[2fr_3fr] lg:gap-16">
            <div>
                <h2
                    id="form-title"
                    class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
                >
                    {{
                        open
                            ? 'Tell us about your home'
                            : 'Register your interest'
                    }}
                </h2>
                <p class="mt-3 text-lg text-muted-foreground">
                    {{
                        open
                            ? "We'll reply within two working days. There's no obligation."
                            : "Tell us about your home and we'll be in touch as soon as we're ready to take on homes. There's no obligation."
                    }}
                </p>
            </div>

            <form
                class="space-y-10"
                novalidate
                @submit.prevent="submit"
                @input.once="onFirstInput"
            >
                <p
                    v-if="firstError"
                    role="alert"
                    class="rounded-xl border border-destructive/30 bg-bad-soft px-4 py-3 font-medium text-bad"
                >
                    Please check the form: {{ firstError }}
                </p>

                <div class="space-y-2">
                    <ChoiceGroup
                        v-model="form.details.service"
                        legend="What would you like help with?"
                        :options="options.services"
                    />
                    <p
                        v-if="error('details.service')"
                        class="text-sm font-medium text-destructive"
                    >
                        {{ error('details.service') }}
                    </p>
                </div>

                <fieldset class="space-y-5">
                    <legend class="text-xl font-semibold">Your home</legend>
                    <FormText
                        v-model="form.details.area"
                        label="Where is it?"
                        hint="The area and the first part of the postcode is enough, for example Battersea, SW11."
                        required
                        :maxlength="80"
                        :error="error('details.area')"
                    />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormSelect
                            v-model="form.details.property_type"
                            label="What kind of home?"
                            :options="options.propertyTypes"
                            placeholder="Choose one"
                            optional
                            :error="error('details.property_type')"
                        />
                        <FormSelect
                            v-if="form.details.property_type !== 'studio'"
                            v-model="form.details.bedrooms"
                            label="Bedrooms"
                            :options="bedroomChoices"
                            placeholder="Choose one"
                            optional
                            :error="error('details.bedrooms')"
                        />
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormSelect
                            v-model="form.details.situation"
                            label="Is it let at the moment?"
                            :options="options.situations"
                            placeholder="Choose one"
                            optional
                            :error="error('details.situation')"
                        />
                        <FormText
                            v-model.number="form.details.homes"
                            label="How many homes would you like help with?"
                            type="number"
                            inputmode="numeric"
                            :min="1"
                            :max="500"
                            :error="error('details.homes')"
                        />
                    </div>
                </fieldset>

                <fieldset class="space-y-5">
                    <legend class="text-xl font-semibold">About you</legend>
                    <FormText
                        v-model="form.name"
                        label="Your name"
                        autocomplete="name"
                        required
                        :error="form.errors.name"
                    />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <FormText
                            v-model="form.email"
                            label="Email address"
                            type="email"
                            inputmode="email"
                            autocomplete="email"
                            required
                            :error="form.errors.email"
                        />
                        <FormText
                            v-model="form.phone"
                            label="Phone number"
                            type="tel"
                            inputmode="tel"
                            autocomplete="tel"
                            optional
                            :error="form.errors.phone"
                        />
                    </div>
                    <FormTextarea
                        v-model="form.message"
                        label="Anything else we should know?"
                        optional
                        hint="For example when the home will be free, or the rent you have in mind."
                        :rows="5"
                        :maxlength="3000"
                        :error="form.errors.message"
                    />
                </fieldset>

                <div class="hidden" aria-hidden="true">
                    <label
                        >Leave this empty
                        <input
                            v-model="form.website"
                            type="text"
                            tabindex="-1"
                            autocomplete="off"
                    /></label>
                </div>

                <div class="space-y-4 border-t border-border pt-8">
                    <Button
                        type="submit"
                        class="min-h-12 px-8 text-base"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing
                                ? 'Sending'
                                : open
                                  ? 'Send'
                                  : 'Register my interest'
                        }}
                    </Button>
                    <p class="text-sm text-muted-foreground">
                        We only use your details to reply to you. Read our
                        <Link
                            :href="privacy.url()"
                            class="underline underline-offset-4"
                            >privacy notice</Link
                        >.
                    </p>
                </div>
            </form>
        </div>
    </section>
</template>
