<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ContentPage from '@/components/site/ContentPage.vue';
import PlaceholderArt from '@/components/site/PlaceholderArt.vue';
import { telUrl } from '@/lib/contact';
import { landlords } from '@/routes';
import { create as enquire } from '@/routes/enquiries';
import { index as homesIndex } from '@/routes/properties';

const page = usePage();
const site = computed(() => page.props.site);
const phoneUrl = computed(() => telUrl(site.value?.phone));
</script>

<template>
    <ContentPage
        title="About us"
        intro="We're a privately owned lettings business. We let rooms and homes across London, from Hammersmith to London Bridge, and a cottage in the Surrey Hills, and we look after every one of them ourselves."
        read-text="About us. We're a privately owned lettings business. We let rooms and homes across London, from Hammersmith to London Bridge, and a cottage in the Surrey Hills, and we look after every one of them ourselves."
    >
        <div class="aspect-[16/7] overflow-hidden rounded-2xl">
            <PlaceholderArt kind="semi" />
        </div>

        <section aria-labelledby="who">
            <h2 id="who">Who we are</h2>
            <p>
                The homes are privately owned, and we manage them ourselves
                instead of using a letting agent.
                <template v-if="site?.contactName"
                    >{{ site.contactName }} looks after them day to
                    day.</template
                >
                When you message us, you're dealing directly with your landlord,
                not an agent.
            </p>
            <p v-if="site?.agency">
                Own a home in London or Surrey? We can let it or look after it
                for you too. See our
                <Link :href="landlords.url()">page for landlords</Link>.
            </p>
        </section>

        <section aria-labelledby="how">
            <h2 id="how">How we work</h2>
            <ul>
                <li>
                    <strong>Repairs come first.</strong> Report a problem online
                    at any time, with photos, and follow what happens next.
                </li>
                <li>
                    <strong>Clear rent.</strong> Every room shows its rent up
                    front, and we never charge admin fees.
                </li>
                <li>
                    <strong>Safe homes.</strong> Gas and electrical safety
                    checks are done on time, and deposits are always protected.
                </li>
                <li>
                    <strong>Easy to read.</strong> This website lets you make
                    the text bigger, change the font or hear it read aloud. Try
                    the Aa button at the top of the page.
                </li>
            </ul>
        </section>

        <section aria-labelledby="contact">
            <h2 id="contact">Say hello</h2>
            <p>
                Have a look at
                <Link :href="homesIndex.url()">our homes and rooms</Link>, or
                <Link :href="enquire.url()">send us a message</Link>.
                <template v-if="phoneUrl">
                    You can also call us on
                    <a :href="phoneUrl">{{ site?.phone }}</a>.
                </template>
            </p>
            <p v-if="site?.hours" class="text-muted-foreground">
                {{ site.hours }}
            </p>
        </section>
    </ContentPage>
</template>
