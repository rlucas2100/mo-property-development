<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Mail, MessageCircle, Phone } from '@lucide/vue';
import { computed } from 'vue';
import BrandName from '@/components/brand/BrandName.vue';
import { telUrl, whatsappUrl } from '@/lib/contact';
import {
    about,
    accessibility,
    cookies,
    credits,
    landlords,
    login,
    london,
    privacy,
    shortStays,
    surrey,
} from '@/routes';
import { create as enquire } from '@/routes/enquiries';
import { index as homes } from '@/routes/properties';
import { help as tenantsHelp } from '@/routes/tenants';

const page = usePage();
const site = computed(() => page.props.site);
const phoneUrl = computed(() => telUrl(site.value?.phone));
const whatsapp = computed(() => whatsappUrl(site.value?.whatsapp));

const groups = computed(() => [
    {
        heading: 'Find a home',
        links: [
            { label: 'All homes and rooms', href: homes.url() },
            { label: 'Homes in London', href: london.url() },
            { label: 'Homes in Surrey', href: surrey.url() },
            { label: 'Short stays', href: shortStays.url() },
        ],
    },
    {
        heading: 'Living with us',
        links: [
            { label: 'Help for tenants', href: tenantsHelp.url() },
            { label: 'Ask a question', href: enquire.url() },
            ...(site.value?.agency
                ? [{ label: 'For landlords', href: landlords.url() }]
                : []),
            { label: 'About us', href: about.url() },
        ],
    },
]);
const legal = [
    { label: 'Privacy', href: privacy.url() },
    { label: 'Cookies', href: cookies.url() },
    { label: 'Accessibility', href: accessibility.url() },
    { label: 'Credits', href: credits.url() },
    { label: 'Staff sign in', href: login.url() },
];
</script>

<template>
    <footer
        class="relative mt-24 bg-tyrian-950 text-tyrian-100 print:hidden"
        aria-labelledby="footer-title"
    >
        <div
            aria-hidden="true"
            class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-gold-400 to-transparent"
        />
        <h2 id="footer-title" class="sr-only">About this website</h2>
        <div
            class="mx-auto grid max-w-7xl gap-12 px-4 py-14 sm:px-6 md:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.2fr] lg:px-8"
        >
            <div class="space-y-4">
                <BrandName inverse />
                <p
                    class="max-w-xs text-[0.95rem] leading-relaxed text-tyrian-200"
                >
                    {{ site?.tagline }}
                </p>
            </div>

            <nav
                v-for="group in groups"
                :key="group.heading"
                :aria-label="group.heading"
            >
                <h3 class="font-display text-xl font-semibold text-white">
                    {{ group.heading }}
                </h3>
                <ul class="mt-4 space-y-2.5">
                    <li v-for="link in group.links" :key="link.href">
                        <Link
                            :href="link.href"
                            class="text-tyrian-200 underline-offset-4 hover:text-white hover:underline"
                            >{{ link.label }}</Link
                        >
                    </li>
                </ul>
            </nav>

            <div>
                <h3 class="font-display text-xl font-semibold text-white">
                    Get in touch
                </h3>
                <ul class="mt-4 space-y-3">
                    <li v-if="phoneUrl">
                        <a
                            :href="phoneUrl"
                            class="inline-flex items-center gap-2.5 hover:text-white"
                            ><Phone class="size-4 text-gold-400" />{{
                                site?.phone
                            }}</a
                        >
                    </li>
                    <li v-if="whatsapp">
                        <a
                            :href="whatsapp"
                            class="inline-flex items-center gap-2.5 hover:text-white"
                            rel="noopener"
                            target="_blank"
                            ><MessageCircle
                                class="size-4 text-gold-400"
                            />WhatsApp us<span class="sr-only">
                                (opens WhatsApp)</span
                            ></a
                        >
                    </li>
                    <li v-if="site?.email">
                        <a
                            :href="`mailto:${site.email}`"
                            class="inline-flex items-center gap-2.5 break-all hover:text-white"
                            ><Mail class="size-4 shrink-0 text-gold-400" />{{
                                site.email
                            }}</a
                        >
                    </li>
                    <li>
                        <Link
                            :href="enquire.url()"
                            class="font-medium text-gold-300 underline underline-offset-4 hover:text-gold-200"
                            >Send us a message</Link
                        >
                    </li>
                    <li v-if="site?.hours" class="text-sm text-tyrian-300">
                        {{ site.hours }}
                    </li>
                </ul>
            </div>
        </div>

        <div class="border-t border-white/10">
            <div
                class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-6 text-sm text-tyrian-300 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8"
            >
                <p>
                    © {{ site?.year }} {{ site?.brand }}. Website by
                    <a
                        href="https://github.com/rlucas2100"
                        class="underline underline-offset-4 hover:text-white"
                        rel="noopener"
                        >Ryan Lucas</a
                    >.
                </p>
                <ul class="flex flex-wrap gap-x-5 gap-y-2">
                    <li v-for="link in legal" :key="link.href">
                        <Link
                            :href="link.href"
                            class="underline-offset-4 hover:text-white hover:underline"
                            >{{ link.label }}</Link
                        >
                    </li>
                </ul>
            </div>
        </div>
    </footer>
</template>
