<script setup lang="ts">
import { computed, useId } from 'vue';

const props = defineProps<{
    label: string;
    hint?: string | null;
    error?: string | null;
    optional?: boolean;
    id?: string;
    srLabel?: boolean;
}>();
const generated = useId();
const fieldId = computed(() => props.id ?? generated);
const describedby = computed(
    () =>
        [
            props.hint ? `${fieldId.value}-hint` : null,
            props.error ? `${fieldId.value}-error` : null,
        ]
            .filter(Boolean)
            .join(' ') || undefined,
);
</script>

<template>
    <div class="grid content-start gap-1.5">
        <label
            :for="fieldId"
            class="text-[0.95rem] font-medium"
            :class="{ 'sr-only': srLabel }"
        >
            {{ label }}
            <span v-if="optional" class="font-normal text-muted-foreground"
                >(optional)</span
            >
        </label>
        <p
            v-if="hint"
            :id="`${fieldId}-hint`"
            class="-mt-0.5 text-sm text-muted-foreground"
        >
            {{ hint }}
        </p>
        <slot :id="fieldId" :describedby="describedby" :invalid="!!error" />
        <p
            v-if="error"
            :id="`${fieldId}-error`"
            class="text-sm font-medium text-destructive"
        >
            {{ error }}
        </p>
    </div>
</template>
