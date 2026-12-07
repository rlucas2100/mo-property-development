<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Flame, Phone } from '@lucide/vue';
import { computed } from 'vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import ContentPage from '@/components/site/ContentPage.vue';
import { telUrl } from '@/lib/contact';
import { create as enquire } from '@/routes/enquiries';

defineProps<{
    priorities: { key: string; label: string; hint: string; hours: number }[];
    bankNote: string | null;
}>();

const page = usePage();
const site = computed(() => page.props.site);
const phoneUrl = computed(() => telUrl(site.value?.phone));

function within(hours: number): string {
    if (!hours) {
        return '';
    }

    if (hours <= 48) {
        return `within ${hours} hours`;
    }

    if (hours < 168) {
        return `within ${Math.round(hours / 24)} days`;
    }

    const weeks = Math.round(hours / 168);

    return `within ${weeks} ${weeks === 1 ? 'week' : 'weeks'}`;
}
</script>

<template>
    <ContentPage
        title="Help for tenants"
        intro="Living in one of our homes? Here is how to report a problem, what happens next, and what you can expect from us."
        read-text="Help for tenants. To report a repair or send us a message, use your own tenant page. The link is in your welcome text and email."
    >
        <section aria-labelledby="report">
            <h2 id="report">Report a repair or send a message</h2>
            <p>
                Use your own tenant page. The link is in your welcome text and
                email. On it you can report a repair with photos, see what is
                happening with it, check your rent and send us a message at any
                time.
            </p>
            <p>
                Lost the link?
                <Link :href="enquire.url({ query: { type: 'general' } })"
                    >Ask us for a new one</Link
                >
                and we'll send it to the phone number or email we have for you.
            </p>
        </section>

        <section
            aria-labelledby="emergency"
            class="rounded-2xl border border-bad/30 bg-bad-soft/50 p-6"
        >
            <h2 id="emergency" class="flex items-center gap-2">
                <Flame class="size-7 text-bad" aria-hidden="true" /> In an
                emergency
            </h2>
            <p v-if="site?.emergency" class="text-lg">{{ site.emergency }}</p>
            <p>
                Then let us know on your tenant page, choosing
                <strong>Emergency</strong>, so we can get it made safe.
                <template v-if="phoneUrl">
                    You can also call us on
                    <a :href="phoneUrl" class="inline-flex items-center gap-1"
                        ><Phone class="size-4" aria-hidden="true" />{{
                            site?.phone
                        }}</a
                    >.
                </template>
            </p>
        </section>

        <section aria-labelledby="how-fast">
            <h2 id="how-fast">How quickly we fix things</h2>
            <p>
                When you report a problem, choose how serious it is. These are
                the times we aim for:
            </p>
            <ul class="!list-none !pl-0">
                <li
                    v-for="priority in priorities"
                    :key="priority.key"
                    class="flex flex-wrap items-baseline gap-x-3 gap-y-1 border-b border-border py-3"
                >
                    <StatusBadge
                        :label="priority.label"
                        :status="priority.key"
                    />
                    <span>{{ priority.hint }}</span>
                    <span v-if="priority.hours" class="text-muted-foreground"
                        >(we aim for {{ within(priority.hours) }})</span
                    >
                </li>
            </ul>
            <p>
                Damp and mould are always treated seriously. Please tell us as
                soon as you see it, with a photo if you can.
            </p>
        </section>

        <section aria-labelledby="rent">
            <h2 id="rent">Paying rent</h2>
            <p v-if="bankNote">{{ bankNote }}</p>
            <p v-else>
                Please pay by standing order on the day your tenancy agreement
                says. Your tenant page shows what you have paid and when the
                next payment is due.
            </p>
            <p>
                If you are worried about paying, please tell us early. We would
                much rather talk and find a way through together.
            </p>
        </section>

        <section aria-labelledby="rights">
            <h2 id="rights">What you can expect from us</h2>
            <ul>
                <li>
                    Your deposit is protected in a government-approved scheme.
                </li>
                <li>
                    Gas appliances are checked by a Gas Safe engineer every
                    year, and the electrics at least every five years. You get a
                    copy of each certificate.
                </li>
                <li>
                    There are smoke alarms on every floor, and carbon monoxide
                    alarms where they are needed.
                </li>
                <li>
                    We give you at least 24 hours' notice before visiting,
                    except in an emergency.
                </li>
                <li>
                    Rent goes up at most once a year, and we always tell you in
                    writing well in advance.
                </li>
            </ul>
            <p>
                For independent advice about your rights, see the
                <a
                    href="https://www.gov.uk/private-renting"
                    target="_blank"
                    rel="noopener"
                    >government's guide to private renting</a
                >
                or
                <a
                    href="https://england.shelter.org.uk/housing_advice"
                    target="_blank"
                    rel="noopener"
                    >Shelter's housing advice</a
                >.
            </p>
        </section>
    </ContentPage>
</template>
