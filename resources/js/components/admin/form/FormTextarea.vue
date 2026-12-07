<script setup lang="ts">
import Field from '@/components/admin/form/Field.vue';
import { fieldClass } from '@/lib/ui';

withDefaults(
    defineProps<{
        label: string;
        hint?: string | null;
        error?: string | null;
        optional?: boolean;
        rows?: number;
        placeholder?: string;
        maxlength?: number;
        required?: boolean;
        srLabel?: boolean;
    }>(),
    {
        hint: null,
        error: null,
        rows: 4,
        placeholder: undefined,
        maxlength: undefined,
    },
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
        <textarea
            :id="id"
            v-model="model"
            :rows="rows"
            :class="[fieldClass, 'leading-relaxed']"
            :placeholder="placeholder"
            :maxlength="maxlength"
            :required="required"
            :aria-describedby="describedby"
            :aria-invalid="invalid || undefined"
        />
    </Field>
</template>
