<script setup lang="ts">
import ContentPage from '@/components/site/ContentPage.vue';
</script>

<template>
    <ContentPage
        title="Credits"
        intro="Who made this website, and the maps, fonts and software it uses."
    >
        <section aria-labelledby="made">
            <h2 id="made">Website</h2>
            <p>
                Designed and built by
                <a href="https://github.com/rlucas2100" rel="noopener"
                    >Ryan Lucas</a
                >. The drawings of the homes and the London and Surrey scenery
                were made for this site.
            </p>
        </section>

        <section aria-labelledby="maps">
            <h2 id="maps">Maps and locations</h2>
            <ul>
                <li>
                    Map data &copy;
                    <a
                        href="https://www.openstreetmap.org/copyright"
                        rel="noopener"
                        >OpenStreetMap contributors</a
                    >, available under the Open Database Licence.
                </li>
                <li>
                    Map pictures come from the
                    <a href="https://www.openstreetmap.org" rel="noopener"
                        >OpenStreetMap</a
                    >
                    tile servers, run by volunteers. Thank you.
                </li>
                <li>
                    Interactive maps use
                    <a href="https://leafletjs.com" rel="noopener">Leaflet</a>.
                </li>
                <li>
                    <a href="https://db-ip.com" rel="noopener"
                        >IP geolocation by DB-IP</a
                    >, used under the
                    <a
                        href="https://creativecommons.org/licenses/by/4.0/"
                        rel="noopener"
                        >Creative Commons Attribution 4.0 licence</a
                    >. It works out a visitor's town for our statistics, only
                    for visitors who allow them.
                </li>
            </ul>
        </section>

        <section aria-labelledby="fonts">
            <h2 id="fonts">Fonts</h2>
            <p>
                All three fonts are free to use under the SIL Open Font Licence,
                and are served from this website rather than a font company.
            </p>
            <ul>
                <li>
                    <strong>Lexend</strong> by Bonnie Shaver-Troup and Thomas
                    Jockin, designed to make reading easier.
                </li>
                <li>
                    <strong>Atkinson Hyperlegible</strong> by the Braille
                    Institute, with letters that are hard to mix up.
                </li>
                <li>
                    <strong>Cormorant Garamond</strong> by Christian Thalmann,
                    used for headings.
                </li>
            </ul>
        </section>

        <section aria-labelledby="software">
            <h2 id="software">Software</h2>
            <p>
                Built with Laravel, Vue, Inertia, Tailwind CSS, reka-ui,
                FullCalendar, Chart.js and Lucide icons, all open-source
                projects. Thank you to everyone who makes them.
            </p>
        </section>
    </ContentPage>
</template>
