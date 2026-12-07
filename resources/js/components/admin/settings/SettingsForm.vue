<script setup lang="ts">
/*
 * One section of the settings page. It sends only its own fields, so saving
 * one section never changes another. The fields go in the default slot.
 */
import { Button } from '@/components/ui/button';
import { clean } from '@/lib/forms';
import { update } from '@/routes/admin/settings';

/* Any useForm() object. */
type SectionForm = {
    processing: boolean;
    transform(callback: (data: Record<string, unknown>) => object): {
        put(url: string, options?: object): void;
    };
};

const props = withDefaults(
    defineProps<{ form: SectionForm; saveLabel?: string }>(),
    { saveLabel: 'Save' },
);

function submit(): void {
    props.form
        .transform((data) => clean(data))
        .put(update.url(), { preserveScroll: true });
}
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <slot />
        <Button type="submit" class="min-h-11" :disabled="form.processing">{{
            saveLabel
        }}</Button>
    </form>
</template>
