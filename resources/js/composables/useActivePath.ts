import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/* Is a link the page we're on (or a page inside it)? */
export function useActivePath() {
    const page = usePage();
    const path = computed(
        () =>
            new URL(
                page.url,
                typeof window === 'undefined'
                    ? 'http://localhost'
                    : window.location.origin,
            ).pathname.replace(/\/$/, '') || '/',
    );

    function pathOf(href: string): string {
        return (
            new URL(
                href,
                typeof window === 'undefined'
                    ? 'http://localhost'
                    : window.location.origin,
            ).pathname.replace(/\/$/, '') || '/'
        );
    }

    function isActive(href: string, exact = false): boolean {
        const target = pathOf(href);

        return exact
            ? path.value === target
            : path.value === target || path.value.startsWith(`${target}/`);
    }

    return { path, isActive };
}
