import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, reactive, watch } from 'vue';
import type { Query } from '@/lib/url';
import { withQuery } from '@/lib/url';

/**
 * Filters and search for a list page. Changing a value reloads the list
 * (after a short pause while typing) and keeps it in the address, so the
 * back button and shared links work.
 */
export function useFilters<T extends Query>(
    url: () => string,
    initial: T,
    options: { delay?: number } = {},
): T {
    const filters = reactive({ ...initial }) as T;
    let timer: ReturnType<typeof setTimeout> | undefined;

    watch(
        () => ({ ...filters }),
        (value) => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                router.get(
                    withQuery(url(), value),
                    {},
                    {
                        preserveState: true,
                        preserveScroll: true,
                        replace: true,
                    },
                );
            }, options.delay ?? 350);
        },
    );

    onBeforeUnmount(() => clearTimeout(timer));

    return filters;
}
