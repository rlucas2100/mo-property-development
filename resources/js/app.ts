import '@fontsource-variable/lexend';
import '@fontsource-variable/cormorant-garamond';
import '@fontsource/atkinson-hyperlegible/400.css';
import '@fontsource/atkinson-hyperlegible/700.css';
import { createInertiaApp, router } from '@inertiajs/vue3';
import { initializeTheme } from '@/composables/useAppearance';
import { applyReading } from '@/composables/useReading';
import AdminLayout from '@/layouts/AdminLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import { startStatistics } from '@/lib/statistics';
import type { ReadingSettings, SharedAnalytics } from '@/types';

let brand = 'Tyrian Homes';

type Shared = {
    name?: string;
    reading?: ReadingSettings | null;
    analytics?: SharedAnalytics;
};

void createInertiaApp({
    title: (title) =>
        !title || title === brand ? brand : `${title} | ${brand}`,
    layout: (name) => {
        switch (true) {
            case name.startsWith('site/') || name === 'Error':
                return SiteLayout;
            case name.startsWith('admin/'):
                return AdminLayout;
            case name.startsWith('settings/'):
                return [AdminLayout, SettingsLayout];
            case name.startsWith('auth/') || name === 'Setup':
                return AuthLayout;
            default:
                return null;
        }
    },
    withApp: (app, { page }) => {
        const props = page.props as Shared;
        brand = props.name ?? brand;
        applyReading(props.reading);
        startStatistics(props.analytics);

        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#c9a96e',
        delay: 200,
    },
});

router.on('navigate', (event) => {
    const props = event.detail.page.props as Shared;
    brand = props.name ?? brand;
    applyReading(props.reading);
});

// Light or dark colours, before anything is drawn.
initializeTheme();

// Messages from the server ("Saved", "Sent") shown as a toast.
initializeFlashToast();
