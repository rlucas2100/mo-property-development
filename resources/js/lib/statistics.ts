import { router } from '@inertiajs/vue3';
import type { SharedAnalytics } from '@/types';

/*
| Visitor statistics, only for visitors who said yes in the cookie banner
| (the server checks again on every message). Sends: each page viewed, the
| time spent on it, and clicks on photos, maps, tours and the enquiry form.
| Never anything typed into a form.
*/

type Kind =
    | 'page_view'
    | 'engagement'
    | 'gallery'
    | 'map'
    | 'tour'
    | 'enquiry_start';

let allowed = false;
let collectUrl: string | null = null;
let currentUrl: string | null = null;
let firstView = true;
let activeSince: number | null = null;
let activeMs = 0;
let sentForView = true;

function send(
    type: Kind,
    extra: Record<string, unknown> = {},
    url: string = window.location.href,
): void {
    if (!allowed || !collectUrl) {
        return;
    }

    const body = JSON.stringify({ type, url, ...extra });

    try {
        if (
            navigator.sendBeacon?.(
                collectUrl,
                new Blob([body], { type: 'application/json' }),
            )
        ) {
            return;
        }
    } catch {
        // fall back to fetch below
    }

    void fetch(collectUrl, {
        method: 'POST',
        body,
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        keepalive: true,
    }).catch(() => undefined);
}

function pause(): void {
    if (activeSince !== null) {
        activeMs += performance.now() - activeSince;
        activeSince = null;
    }
}

function resume(): void {
    if (activeSince === null && document.visibilityState === 'visible') {
        activeSince = performance.now();
    }
}

/** One "time on page" message per page viewed. */
function finishView(): void {
    if (sentForView || !currentUrl) {
        return;
    }

    pause();
    const seconds = Math.round(activeMs / 1000);

    if (seconds >= 1) {
        send('engagement', { seconds }, currentUrl);
    }

    sentForView = true;
}

function startView(): void {
    // A refresh of the same page (new data, not a new page) is the same view.
    if (allowed && !sentForView && currentUrl === window.location.href) {
        return;
    }

    finishView();

    if (!allowed) {
        currentUrl = null;

        return;
    }

    currentUrl = window.location.href;
    send(
        'page_view',
        firstView ? { referrer: document.referrer || null } : {},
        currentUrl,
    );
    firstView = false;
    activeMs = 0;
    activeSince = null;
    sentForView = false;
    resume();
}

function configure(analytics: SharedAnalytics | undefined): void {
    collectUrl = analytics?.collectUrl ?? null;
    allowed = Boolean(analytics?.track);
}

/** Called once, when the app starts. */
export function startStatistics(initial: SharedAnalytics | undefined): void {
    if (typeof window === 'undefined') {
        return;
    }

    configure(initial);
    startView();

    router.on('navigate', (event) => {
        configure(
            (event.detail.page.props as { analytics?: SharedAnalytics })
                .analytics,
        );
        startView();
    });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') {
            finishView();
        } else {
            resume();
        }
    });
    window.addEventListener('pagehide', finishView);
}

/** The visitor has just said yes (or no) in the banner. */
export function consentChanged(
    yes: boolean,
    analytics?: SharedAnalytics,
): void {
    if (analytics?.collectUrl) {
        collectUrl = analytics.collectUrl;
    }

    if (yes && !allowed) {
        allowed = true;
        startView();
    } else if (!yes) {
        finishView();
        allowed = false;
        currentUrl = null;
    }
}

/** A click on the photos, the map, a virtual tour or the enquiry form. */
export function track(
    kind: 'gallery' | 'map' | 'tour' | 'enquiry_start',
): void {
    send(kind);
}
