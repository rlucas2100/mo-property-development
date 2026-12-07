<script setup lang="ts">
import Field from '@/components/admin/form/Field.vue';
import { fieldClass } from '@/lib/ui';

withDefaults(
    defineProps<{
        label: string;
        hint?: string | null;
        error?: string | null;
        optional?: boolean;
        type?: string;
        placeholder?: string;
        autocomplete?: string;
        inputmode?:
            | 'text'
            | 'numeric'
            | 'decimal'
            | 'tel'
            | 'email'
            | 'url'
            | 'search';
        required?: boolean;
        min?: string | number;
        max?: string | number;
        step?: string | number;
        maxlength?: number;
        srLabel?: boolean;
        disabled?: boolean;
    }>(),
    {
        hint: null,
        error: null,
        type: 'text',
        placeholder: undefined,
        autocomplete: 'off',
        inputmode: undefined,
        min: undefined,
        max: undefined,
        step: undefined,
        maxlength: undefined,
    },
);
const model = defineModel<string | number | null | undefined>();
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
        <input
            :id="id"
            v-model="model"
            :type="type"
            :class="fieldClass"
            :placeholder="placeholder"
            :autocomplete="autocomplete"
            :inputmode="inputmode"
            :required="required"
            :min="min"
            :max="max"
            :step="step"
            :maxlength="maxlength"
            :disabled="disabled"
            :aria-describedby="describedby"
            :aria-invalid="invalid || undefined"
        />
    </Field>
</template>
