<script setup lang="ts">
import Field from '@/components/admin/form/Field.vue';
import { fieldClass } from '@/lib/ui';

type Value = string | number | null;

withDefaults(
    defineProps<{
        label: string;
        options: { value: Value; label: string; disabled?: boolean }[];
        hint?: string | null;
        error?: string | null;
        optional?: boolean;
        placeholder?: string | null;
        required?: boolean;
        srLabel?: boolean;
        disabled?: boolean;
    }>(),
    { hint: null, error: null, placeholder: null },
);
const model = defineModel<Value | undefined>();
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
        <select
            :id="id"
            v-model="model"
            :class="[fieldClass, 'pr-8']"
            :required="required"
            :disabled="disabled"
            :aria-describedby="describedby"
            :aria-invalid="invalid || undefined"
        >
            <option v-if="placeholder !== null" :value="null">
                {{ placeholder }}
            </option>
            <option
                v-for="option in options"
                :key="String(option.value)"
                :value="option.value"
                :disabled="option.disabled"
            >
                {{ option.label }}
            </option>
        </select>
    </Field>
</template>
