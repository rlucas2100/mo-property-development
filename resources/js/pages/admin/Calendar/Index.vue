<script setup lang="ts">
import type {
    CalendarOptions,
    EventInput,
    EventSourceFuncArg,
} from '@fullcalendar/core';
import enGbLocale from '@fullcalendar/core/locales/en-gb';
import dayGridPlugin from '@fullcalendar/daygrid';
import listPlugin from '@fullcalendar/list';
import timeGridPlugin from '@fullcalendar/timegrid';
import FullCalendar from '@fullcalendar/vue3';
import { Link, router } from '@inertiajs/vue3';
import { Copy, Plus, RefreshCw } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import ShortLetMeter from '@/components/admin/ShortLetMeter.vue';
import { Button } from '@/components/ui/button';
import { copyText } from '@/lib/clipboard';
import { relative } from '@/lib/format';
import { create as createBooking } from '@/routes/admin/bookings';
import { events as eventsRoute, privateLink } from '@/routes/admin/calendar';
import type { HomeOption, Option } from '@/types';

type FeedEvent = {
    id: string;
    type: string;
    title: string;
    start: string;
    end: string | null;
    allDay: boolean;
    url: string | null;
    property: string | null;
    description: string | null;
};

const props = defineProps<{
    types: Option[];
    homes: HomeOption[];
    privateFeedUrl: string | null;
    shortStays: {
        id: number;
        name: string;
        feedUrl: string;
        icalLinked: boolean;
        syncedAt: string | null;
        limit: {
            applies: boolean;
            nights: number;
            limit: number;
            left: number;
            level: 'none' | 'fine' | 'close' | 'over';
        };
    }[];
    canManageBookings: boolean;
}>();

const shown = ref<string[]>(props.types.map((t) => t.value));
const home = ref<string | null>(null);
const failed = ref(false);
const calendar = ref<InstanceType<typeof FullCalendar> | null>(null);
/* Phones start on the list, which is easier to read on a small screen. */
const narrow =
    typeof window !== 'undefined' &&
    window.matchMedia('(max-width: 767px)').matches;

function toggle(type: string): void {
    shown.value = shown.value.includes(type)
        ? shown.value.filter((t) => t !== type)
        : [...shown.value, type];
}

watch([shown, home], () => calendar.value?.getApi().refetchEvents());

async function load(info: EventSourceFuncArg): Promise<EventInput[]> {
    failed.value = false;

    if (!shown.value.length) {
        return [];
    }

    const url = eventsRoute.url({
        query: {
            start: info.startStr.slice(0, 10),
            end: info.endStr.slice(0, 10),
            types:
                shown.value.length === props.types.length
                    ? undefined
                    : shown.value,
            property: home.value ?? undefined,
        },
    });

    try {
        const response = await fetch(url, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error(String(response.status));
        }

        const list = (await response.json()) as FeedEvent[];

        return list.map((e) => ({
            id: e.id,
            title: e.title,
            start: e.start,
            end: e.end ?? undefined,
            allDay: e.allDay,
            url: e.url ?? undefined,
            classNames: [`kind-${e.type}`],
            extendedProps: { description: e.description },
        }));
    } catch {
        failed.value = true;

        return [];
    }
}

const options = computed<CalendarOptions>(() => ({
    plugins: [dayGridPlugin, timeGridPlugin, listPlugin],
    locale: enGbLocale,
    initialView: narrow ? 'listMonth' : 'dayGridMonth',
    headerToolbar: narrow
        ? { left: 'prev,next', center: 'title', right: 'today' }
        : {
              left: 'prev,next today',
              center: 'title',
              right: 'dayGridMonth,timeGridWeek,listMonth',
          },
    footerToolbar: narrow ? { center: 'dayGridMonth,listMonth' } : undefined,
    buttonText: { today: 'Today', month: 'Month', week: 'Week', list: 'List' },
    buttonHints: { prev: 'Previous $0', next: 'Next $0', today: 'Go to today' },
    height: 'auto',
    eventDisplay: 'block',
    dayMaxEventRows: 4,
    moreLinkText: (n: number) => `${n} more`,
    noEventsText: 'Nothing on these dates.',
    eventTimeFormat: {
        hour: 'numeric',
        minute: '2-digit',
        omitZeroMinute: true,
        meridiem: 'short',
        hour12: true,
    },
    slotLabelFormat: {
        hour: 'numeric',
        omitZeroMinute: true,
        meridiem: 'short',
        hour12: true,
    },
    slotMinTime: '07:00:00',
    slotMaxTime: '22:00:00',
    nowIndicator: true,
    events: (info, success, failure) => {
        load(info).then(success, failure);
    },
    eventClick: (arg) => {
        if (arg.event.url) {
            arg.jsEvent.preventDefault();
            router.visit(arg.event.url);
        }
    },
    eventDidMount: (arg) => {
        const description = arg.event.extendedProps.description as
            | string
            | null;

        if (description) {
            arg.el.setAttribute('title', `${arg.event.title}. ${description}`);
        }
    },
}));
</script>

<template>
    <PageHeader
        title="Calendar"
        description="Stays, viewings, repairs, certificates running out, people moving out and jobs to do, all in one place."
    >
        <template v-if="canManageBookings" #actions>
            <Button as-child class="min-h-11">
                <Link :href="createBooking.url()"><Plus /> Add a booking</Link>
            </Button>
        </template>
    </PageHeader>

    <div class="space-y-6">
        <div class="flex flex-wrap items-end gap-x-6 gap-y-4">
            <fieldset>
                <legend class="mb-2 font-medium">Show</legend>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="t in types"
                        :key="t.value"
                        type="button"
                        class="inline-flex min-h-10 items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/40 focus-visible:outline-none"
                        :class="
                            shown.includes(t.value)
                                ? 'border-tyrian-400 bg-tyrian-50 dark:bg-tyrian-950'
                                : 'border-border text-muted-foreground line-through decoration-1'
                        "
                        :aria-pressed="shown.includes(t.value)"
                        @click="toggle(t.value)"
                    >
                        <span
                            class="kind-swatch"
                            :class="`kind-${t.value}`"
                            aria-hidden="true"
                        />
                        {{ t.label }}
                    </button>
                </div>
            </fieldset>
            <div class="w-full max-w-xs">
                <FormSelect
                    v-model="home"
                    label="Home"
                    :options="
                        homes.map((h) => ({ value: h.name, label: h.name }))
                    "
                    placeholder="All homes"
                />
            </div>
        </div>

        <p
            v-if="failed"
            class="rounded-xl border border-bad/30 bg-bad-soft px-5 py-4 text-bad"
            role="alert"
        >
            The calendar couldn't load. Check your connection, then press Today
            to try again.
        </p>

        <div
            class="calendar-shell rounded-2xl border border-border bg-card p-3 sm:p-5"
        >
            <FullCalendar ref="calendar" :options="options" />
        </div>

        <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
            <Panel
                title="On your phone"
                description="See all of this in your phone's calendar. It updates by itself."
            >
                <template v-if="privateFeedUrl">
                    <div class="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            class="min-h-10"
                            @click="
                                copyText(
                                    privateFeedUrl,
                                    'Calendar link copied. Keep it private.',
                                )
                            "
                        >
                            <Copy /> Copy the link
                        </Button>
                        <Button as-child variant="outline" class="min-h-10">
                            <a
                                :href="
                                    privateFeedUrl.replace(
                                        /^https?:/,
                                        'webcal:',
                                    )
                                "
                                >Open in my calendar app</a
                            >
                        </Button>
                    </div>
                    <p class="mt-3 text-sm text-muted-foreground">
                        On an iPhone: Settings, Calendar, Accounts, Add Account,
                        Other, Add Subscribed Calendar, then paste the link. On
                        Google Calendar: Other calendars, From URL. The link
                        shows tenant names, so don't share it.
                    </p>
                </template>
                <p v-else class="text-muted-foreground">
                    Make a private link to add this calendar to your phone.
                </p>
                <template #footer>
                    <ConfirmButton
                        :href="privateLink.url()"
                        method="post"
                        :title="
                            privateFeedUrl
                                ? 'Make a new link?'
                                : 'Make a calendar link?'
                        "
                        :description="
                            privateFeedUrl
                                ? 'The old link stops working. Do this if the link has been shared by mistake.'
                                : 'A private link only you should use.'
                        "
                        :confirm-label="
                            privateFeedUrl ? 'Make a new link' : 'Make the link'
                        "
                        :variant="privateFeedUrl ? 'ghost' : 'default'"
                        size="sm"
                    >
                        <RefreshCw />
                        {{
                            privateFeedUrl
                                ? 'Make a new link'
                                : 'Make a calendar link'
                        }}
                    </ConfirmButton>
                </template>
            </Panel>

            <Panel
                v-if="shortStays.length"
                title="Airbnb and booking sites"
                description="Keep dates in step so a home is never booked twice."
            >
                <ul class="space-y-4">
                    <li v-for="s in shortStays" :key="s.id" class="space-y-3">
                        <ShortLetMeter :name="s.name" :limit="s.limit" />
                        <p
                            class="text-sm"
                            :class="
                                s.icalLinked
                                    ? 'text-muted-foreground'
                                    : 'font-medium text-warn'
                            "
                        >
                            {{
                                s.icalLinked
                                    ? `Airbnb bookings come in by themselves${s.syncedAt ? `, last checked ${relative(s.syncedAt)}` : ''}.`
                                    : "Airbnb's calendar isn't linked yet. Add its link on the home's page."
                            }}
                        </p>
                        <Button
                            variant="outline"
                            size="sm"
                            class="min-h-10"
                            @click="
                                copyText(
                                    s.feedUrl,
                                    'Link copied. Paste it into Airbnb, Import calendar.',
                                )
                            "
                        >
                            <Copy /> Copy the link for Airbnb
                        </Button>
                    </li>
                </ul>
            </Panel>
        </div>
    </div>
</template>
