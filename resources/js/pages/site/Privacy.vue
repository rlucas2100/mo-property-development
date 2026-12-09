<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ContentPage from '@/components/site/ContentPage.vue';
import { cookies } from '@/routes';
import { create as enquire } from '@/routes/enquiries';

const props = defineProps<{
    claude: boolean;
    stripe: boolean;
    statistics: { enabled: boolean; rawDays: number; summaryMonths: number };
    updated: string;
}>();

const page = usePage();
const site = computed(() => page.props.site);
const months = computed(() =>
    props.statistics.summaryMonths % 12 === 0
        ? `${props.statistics.summaryMonths / 12} ${props.statistics.summaryMonths === 12 ? 'year' : 'years'}`
        : `${props.statistics.summaryMonths} months`,
);
</script>

<template>
    <ContentPage
        title="Privacy"
        intro="What we collect, why we need it, how long we keep it, and your rights. Written in plain English."
        :updated="updated"
    >
        <section aria-labelledby="who">
            <h2 id="who">Who we are</h2>
            <p>
                {{ site?.brand }} is a privately owned business that lets rooms
                and homes. We decide how your personal information is used, so
                in data protection law we are the "controller".
            </p>
            <p>
                To ask anything about your information,
                <template v-if="site?.email"
                    >email
                    <a :href="`mailto:${site.email}`">{{ site.email }}</a>
                    or </template
                ><Link :href="enquire.url({ query: { type: 'general' } })"
                    >send us a message</Link
                >.
            </p>
        </section>

        <section aria-labelledby="enquiries">
            <h2 id="enquiries">When you send an enquiry</h2>
            <p>
                We collect your name, email, phone number (if you give it), your
                message and any dates you choose. We use them only to reply,
                arrange a viewing or take a booking. The law allows this because
                you asked us to, and it is the first step towards a tenancy or
                booking.
            </p>
            <p>
                Enquiries that don't lead to a tenancy or booking are deleted
                within 12 months.
            </p>
        </section>

        <section aria-labelledby="tenants">
            <h2 id="tenants">If you rent from us</h2>
            <p>
                We keep the details we need to run your tenancy: your contact
                details, your tenancy agreement, rent payments, repair reports,
                photos you send us, and messages between us. Some of this is
                required by law, such as protecting your deposit, keeping safety
                certificates and checking your right to rent.
            </p>
            <p>
                We keep tenancy records for six years after a tenancy ends,
                because tax and legal rules need us to. Then we delete them.
            </p>
            <p v-if="claude">
                Some tenants send long messages. To help us read them quickly, a
                long message may be shortened into a few key points by Claude,
                an AI service from Anthropic. Anthropic processes the text for
                us and does not use it to train its AI. We always keep, and
                read, your full message too.
            </p>
        </section>

        <section v-if="stripe" aria-labelledby="payments">
            <h2 id="payments">Card payments</h2>
            <p>
                Card payments are handled by Stripe. You type your card details
                on Stripe's secure page, so we never see or store your card
                number. Stripe tells us when a payment has been made.
            </p>
        </section>

        <section aria-labelledby="statistics">
            <h2 id="statistics">Website statistics</h2>
            <template v-if="statistics.enabled">
                <p>
                    Only if you say yes in the cookie message, we count visits:
                    which pages were viewed, how long for, the kind of device
                    and browser, the website you came from, and roughly which
                    town you are in. Your town is worked out from your internet
                    address using DB-IP's database, and the address itself is
                    never saved. We never collect your exact location.
                </p>
                <p>
                    Visit details are deleted after
                    {{ statistics.rawDays }} days. After that we keep only
                    totals, such as "120 visits from phones in March", for
                    {{ months }}. You can change your mind at any time on the
                    <Link :href="cookies.url()">cookies page</Link>.
                </p>
            </template>
            <p v-else>We don't collect any visitor statistics at the moment.</p>
        </section>

        <section aria-labelledby="maps">
            <h2 id="maps">Maps, tours and videos</h2>
            <p>
                Our maps load pictures of the map from OpenStreetMap. Like any
                website, it sees your internet address when your browser asks
                for them. Virtual tours and videos only load from their websites
                when you press the button to open them.
            </p>
        </section>

        <section aria-labelledby="staff">
            <h2 id="staff">Text alerts for our team</h2>
            <p>
                Our team can choose to get text alerts on their phones, sent by
                Twilio. These texts only say a first name, which home and a few
                words about what it's about, for example "Repair from Sam:
                leaking tap, Park Flat". They never include a full message or
                anyone's contact details.
            </p>
        </section>

        <section aria-labelledby="sharing">
            <h2 id="sharing">Who else sees your information</h2>
            <p>
                We never sell your information or use it for advertising. We
                share it only with companies that help us run the homes, such as
                our website host, email provider, contractors who come to fix
                something, and the services named above. They may only use it to
                do that job for us. We also share it when the law requires, for
                example with a deposit protection scheme.
            </p>
            <p>
                Some of these companies are based in the United States. They
                protect personal information under UK data protection law, for
                example through the UK and US data bridge or approved contract
                terms.
            </p>
        </section>

        <section aria-labelledby="rights">
            <h2 id="rights">Your rights</h2>
            <p>You can ask us to:</p>
            <ul>
                <li>give you a copy of the information we hold about you</li>
                <li>correct anything that is wrong</li>
                <li>
                    delete your information, if we don't need to keep it by law
                </li>
                <li>stop or limit how we use it</li>
                <li>send it to you or someone else in a common file format</li>
            </ul>
            <p>
                We will reply within one month. If you're not happy with how we
                have handled your information, you can complain to the
                Information Commissioner's Office at
                <a href="https://ico.org.uk/make-a-complaint/" rel="noopener"
                    >ico.org.uk</a
                >
                or on 0303 123 1113.
            </p>
        </section>
    </ContentPage>
</template>
