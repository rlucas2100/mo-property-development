<script setup lang="ts">
/*
 * A money box in pounds, like "800" or "800.50". The server reads pounds and
 * stores whole pence, so the value stays as typed. To fill it from a pence
 * figure, pass it through poundsInput() from '@/lib/format'.
 */
import Field from '@/components/admin/form/Field.vue';
import { fieldClass } from '@/lib/ui';

withDefaults(
    defineProps<{
        label: string;
        hint?: string | null;
        error?: string | null;
        optional?: boolean;
        required?: boolean;
        srLabel?: boolean;
    }>(),
    { hint: null, error: null },
);
const model = defineModel<string | null | undefined>();
</script>

<template>
    <Field
        :label="label"
        :hint="hint"
        :error="error"
        :optional="optional"
        :sr-label="srLabel"
        v-slot="{ id, describedby, invalid }"
    >
        <div class="relative">
            <span
                class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
                >£</span
            >
            <input
                :id="id"
                :value="model ?? ''"
                type="text"
                inputmode="decimal"
                autocomplete="off"
                placeholder="0.00"
                :class="[fieldClass, 'tabular pl-7']"
                :required="required"
                :aria-describedby="describedby"
                :aria-invalid="invalid || undefined"
                @input="model = ($event.target as HTMLInputElement).value"
            />
        </div>
    </Field>
</template>
