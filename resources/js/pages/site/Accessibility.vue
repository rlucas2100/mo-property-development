<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import ContentPage from '@/components/site/ContentPage.vue';
import ReadingPanel from '@/components/ReadingPanel.vue';
import { create as enquire } from '@/routes/enquiries';
</script>

<template>
    <ContentPage
        title="Accessibility"
        intro="We want everyone to be able to use this website, including people with dyslexia, low vision or other disabilities."
        read-text="Accessibility. We want everyone to be able to use this website. Use the Aa button at the top of any page to make the text bigger, change the font, add more space, or switch to a soft cream page."
    >
        <section aria-labelledby="change">
            <h2 id="change">Make it easier to read</h2>
            <p>
                Use the <strong>Aa</strong> button at the top of any page. You
                can:
            </p>
            <ul>
                <li>make the text bigger, in four steps</li>
                <li>
                    choose Lexend or Atkinson Hyperlegible, fonts designed to be
                    easier to read
                </li>
                <li>add more space between letters, words and lines</li>
                <li>
                    switch to a soft cream page with less glare, or to dark
                    colours
                </li>
                <li>turn off movement on the page</li>
                <li>
                    have text read aloud, with your choice of voice and speed
                </li>
            </ul>
            <div><ReadingPanel /></div>
            <p>
                Your choices are kept in your browser, so they're still there
                next time you visit.
            </p>
        </section>

        <section aria-labelledby="built">
            <h2 id="built">How the site is built</h2>
            <ul>
                <li>Plain English, short sentences and short lines of text.</li>
                <li>
                    Strong colour contrast, and colour is never the only way
                    something is shown.
                </li>
                <li>
                    Works with a keyboard alone, with a clear outline showing
                    where you are, and a link to skip to the main content.
                </li>
                <li>
                    Works with screen readers, and you can zoom to 400% without
                    losing anything.
                </li>
                <li>Every form box has a label, and errors say what to fix.</li>
                <li>
                    Everything on our maps is also listed in words below them.
                </li>
            </ul>
            <p>
                We aim to meet the Web Content Accessibility Guidelines (WCAG)
                2.2 at level AA.
            </p>
        </section>

        <section aria-labelledby="known">
            <h2 id="known">Things we know aren't perfect yet</h2>
            <ul>
                <li>
                    The maps can be hard to use with a keyboard or screen
                    reader. The same places, distances and directions links are
                    listed below every map.
                </li>
                <li>
                    Virtual tours and videos come from other websites, which may
                    not be fully accessible. Ask us and we'll describe the home
                    or show you round in person.
                </li>
            </ul>
        </section>

        <section aria-labelledby="help">
            <h2 id="help">Tell us if something doesn't work</h2>
            <p>
                If anything on this site is hard to use, or you need information
                in a different format,
                <Link :href="enquire.url({ query: { type: 'general' } })"
                    >send us a message</Link
                >
                and we'll help. We reply within a day.
            </p>
            <p class="text-muted-foreground">
                This statement was written in December 2026.
            </p>
        </section>
    </ContentPage>
</template>
