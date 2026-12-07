<script setup lang="ts">
/* A button that asks "are you sure?" before doing something hard to undo. */
import type { RequestPayload } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import type { ButtonVariants } from '@/components/ui/button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';

const props = withDefaults(
    defineProps<{
        title: string;
        description?: string | null;
        href: string;
        method?: 'delete' | 'post' | 'put' | 'patch';
        data?: RequestPayload;
        confirmLabel?: string;
        cancelLabel?: string;
        variant?: ButtonVariants['variant'];
        size?: ButtonVariants['size'];
        danger?: boolean;
        label?: string;
    }>(),
    {
        description: null,
        method: 'delete',
        data: () => ({}),
        confirmLabel: 'Yes, delete it',
        cancelLabel: 'Keep it',
        variant: 'outline',
        size: 'default',
        danger: true,
        label: 'Delete',
    },
);
const emit = defineEmits<{ done: [] }>();
const open = ref(false);
const busy = ref(false);

function go(): void {
    router.visit(props.href, {
        method: props.method,
        data: props.data,
        preserveScroll: true,
        onStart: () => (busy.value = true),
        onFinish: () => (busy.value = false),
        onSuccess: () => {
            open.value = false;
            emit('done');
        },
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button :variant="variant" :size="size" class="min-h-10">
                <slot>{{ label }}</slot>
            </Button>
        </DialogTrigger>
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="text-xl">{{ title }}</DialogTitle>
                <DialogDescription v-if="description" class="text-base">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>
            <slot name="body" />
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" class="min-h-11">{{
                        cancelLabel
                    }}</Button>
                </DialogClose>
                <Button
                    :variant="danger ? 'destructive' : 'default'"
                    class="min-h-11"
                    :disabled="busy"
                    @click="go"
                    >{{ confirmLabel }}</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
