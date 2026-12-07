<script setup lang="ts" generic="T extends string | number | boolean">
/* A row of choices built on real radio buttons, so arrow keys and screen readers work. */
import { useId } from 'vue';

type Choice = {
    value: T;
    label: string;
    hint?: string | null;
    class?: string;
    style?: Record<string, string>;
};

defineProps<{
    legend: string;
    options: Choice[];
    hint?: string;
    columns?: 2 | 3 | 4;
}>();
const model = defineModel<T>({ required: true });
const name = useId();
</script>

<template>
    <fieldset class="space-y-2">
        <legend class="text-sm font-semibold text-foreground">
            {{ legend }}
        </legend>
        <p v-if="hint" class="-mt-1 text-sm text-muted-foreground">
            {{ hint }}
        </p>
        <div
            class="grid gap-2"
            :class="{
                'grid-cols-2': columns === 2 || !columns,
                'grid-cols-3': columns === 3,
                'grid-cols-2 sm:grid-cols-4': columns === 4,
            }"
        >
            <label
                v-for="option in options"
                :key="String(option.value)"
                class="relative flex min-h-11 cursor-pointer flex-col justify-center rounded-lg border border-border bg-card px-3 py-2 transition-colors hover:border-tyrian-400 has-[:checked]:border-tyrian-600 has-[:checked]:bg-tyrian-50 has-[:checked]:ring-1 has-[:checked]:ring-tyrian-600 has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ring dark:has-[:checked]:bg-tyrian-900/60"
            >
                <input
                    v-model="model"
                    type="radio"
                    class="sr-only"
                    :name="name"
                    :value="option.value"
                />
                <span
                    class="leading-snug font-medium"
                    :class="option.class"
                    :style="option.style"
                    >{{ option.label }}</span
                >
                <span
                    v-if="option.hint"
                    class="text-xs leading-snug text-muted-foreground"
                    >{{ option.hint }}</span
                >
            </label>
        </div>
    </fieldset>
</template>
