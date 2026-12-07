import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/* What the signed-in person is allowed to do (the server checks again). */
export function useCan() {
    const page = usePage();
    const list = computed(() => page.props.auth?.user?.can ?? []);

    return (permission: string | null | undefined): boolean =>
        !permission || list.value.includes(permission);
}
