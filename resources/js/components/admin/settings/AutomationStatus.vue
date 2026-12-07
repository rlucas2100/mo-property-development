<script setup lang="ts">
/*
 * The automatic jobs: when each last ran, a button to run them now, and the
 * link the hosting's scheduled task (cron) calls every few minutes.
 */
import { AlertTriangle, CircleCheck, Copy, Play } from '@lucide/vue';
import { computed } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import { Button } from '@/components/ui/button';
import { copyText } from '@/lib/clipboard';
import { relative } from '@/lib/format';
import { runNow } from '@/routes/admin/settings';

const props = defineProps<{
    automation: Record<string, string | null>;
    cronUrl: string | null;
}>();

const jobs: { key: string; label: string }[] = [
    { key: 'rent', label: 'Rent added to each tenancy on its due date' },
    {
        key: 'reminders',
        label: 'Reminders for certificates, rent owed and jobs',
    },
    { key: 'calendars', label: 'Airbnb bookings fetched' },
    { key: 'texts', label: 'Text alerts sent' },
    { key: 'analytics', label: 'Visitor statistics added up' },
    { key: 'retention', label: 'Enquiries older than 12 months deleted' },
    { key: 'digest', label: 'Morning email sent' },
];

/* The jobs should run at least once a day. More than 26 hours means the scheduled task has stopped. */
const stale = computed(() => {
    const last = props.automation.last_run;

    return !last || Date.now() - Date.parse(last) > 26 * 3_600_000;
});
</script>

<template>
    <div class="space-y-5">
        <p v-if="!stale" class="flex items-start gap-2 font-medium text-good">
            <CircleCheck class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            Running. Last checked {{ relative(automation.last_run) }}.
        </p>
        <div
            v-else
            class="flex gap-3 rounded-xl border border-bad/30 bg-bad-soft px-5 py-4 text-bad"
            role="alert"
        >
            <AlertTriangle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <p>
                The automatic jobs haven't run
                {{
                    automation.last_run
                        ? `since ${relative(automation.last_run)}`
                        : 'yet'
                }}. Rent charges and reminders are waiting. Press "Run them
                now", and ask Ryan to check the scheduled task on the hosting.
            </p>
        </div>

        <ul class="divide-y divide-border">
            <li
                v-for="job in jobs"
                :key="job.key"
                class="flex flex-wrap items-center justify-between gap-2 py-2.5"
            >
                <span>{{ job.label }}</span>
                <span class="text-sm text-muted-foreground">{{
                    automation[job.key]
                        ? relative(automation[job.key])
                        : 'Not yet'
                }}</span>
            </li>
        </ul>

        <ConfirmButton
            :href="runNow.url()"
            method="post"
            title="Run the automatic jobs now?"
            description="Adds any rent that's due, sends reminders and fetches Airbnb bookings. It takes a few seconds."
            confirm-label="Run them now"
            variant="outline"
        >
            <Play /> Run them now
        </ConfirmButton>

        <details v-if="cronUrl" class="rounded-xl border border-border p-4">
            <summary class="cursor-pointer font-medium">
                For Ryan: the scheduled task link
            </summary>
            <p class="mt-3 text-sm text-muted-foreground">
                In the hosting control panel, add a cron job that runs every 5
                minutes and fetches this link, for example with
                <code class="rounded bg-muted px-1">curl -fsS</code> followed by
                the link. Keep it private.
            </p>
            <Button
                variant="outline"
                size="sm"
                class="mt-3 min-h-10"
                @click="copyText(cronUrl, 'Link copied.')"
                ><Copy /> Copy the link</Button
            >
        </details>
    </div>
</template>
