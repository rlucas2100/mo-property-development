import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { postJson } from '@/lib/http';
import { consentChanged } from '@/lib/statistics';

/* The visitor's cookie choice: only statistics are optional on this site. */

type Action = 'accept_all' | 'reject_optional' | 'custom' | 'withdraw';

const decidedNow = ref<boolean | null>(null);

export function useConsent() {
    const page = usePage();
    const analytics = computed(() => page.props.analytics);
    const saving = ref(false);

    const choice = computed<boolean | null>(
        () => decidedNow.value ?? analytics.value?.consent?.analytics ?? null,
    );
    const showBanner = computed(
        () => Boolean(analytics.value?.banner) && decidedNow.value === null,
    );

    async function save(yes: boolean, action: Action): Promise<boolean> {
        const url = analytics.value?.consentUrl;

        if (!url || saving.value) {
            return false;
        }

        saving.value = true;

        try {
            await postJson(url, {
                analytics: yes,
                action,
                page: window.location.href,
            });
            decidedNow.value = yes;
            consentChanged(yes, analytics.value);
            router.reload({ only: ['analytics'] });

            return true;
        } catch {
            toast.error(
                'Your choice could not be saved just now. Please try again.',
            );

            return false;
        } finally {
            saving.value = false;
        }
    }

    return { analytics, choice, showBanner, saving, save };
}
