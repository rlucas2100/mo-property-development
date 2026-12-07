<script setup lang="ts">
defineProps<{
    label: string;
    hint?: string | null;
    error?: string | null;
    disabled?: boolean;
}>();
const model = defineModel<boolean | undefined>();
</script>

<template>
    <div>
        <label
            class="flex cursor-pointer items-start gap-3 rounded-lg py-1.5"
            :class="{ 'cursor-not-allowed opacity-60': disabled }"
        >
            <input
                v-model="model"
                type="checkbox"
                :disabled="disabled"
                class="mt-0.5 size-5 shrink-0 rounded accent-tyrian-600"
            />
            <span>
                <span class="block font-medium">{{ label }}</span>
                <span v-if="hint" class="block text-sm text-muted-foreground">{{
                    hint
                }}</span>
            </span>
        </label>
        <p v-if="error" class="text-sm font-medium text-destructive">
            {{ error }}
        </p>
    </div>
</template>
