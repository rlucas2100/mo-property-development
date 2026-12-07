<script setup lang="ts">
/* Record a certificate or safety check for one home: dates, reference and a copy. */
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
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
import { today } from '@/lib/format';
import { update } from '@/routes/admin/compliance';
import type { ComplianceRow, ContactOption } from '@/types';

const props = withDefaults(
    defineProps<{
        propertySlug: string;
        propertyName: string;
        item: ComplianceRow;
        /** How many months it lasts; null for a one-off. */
        months?: number | null;
        who?: string | null;
        contacts?: ContactOption[];
        label?: string;
        variant?: 'default' | 'outline' | 'ghost';
    }>(),
    {
        months: null,
        who: null,
        contacts: () => [],
        label: 'Update',
        variant: 'outline',
    },
);

const open = ref(false);
const form = useForm({
    done_on: '',
    expires_on: '',
    reference: '',
    contact_id: null as number | null,
    notes: '',
    not_needed: false,
    file: null as File | null,
});

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    form.clearErrors();
    form.done_on = props.item.done_on ?? '';
    form.expires_on = props.item.expires_on ?? '';
    form.reference = props.item.reference ?? '';
    form.contact_id = null;
    form.notes = props.item.notes ?? '';
    form.not_needed = props.item.not_needed;
    form.file = null;
});

const lasts = computed(() => {
    if (!props.months) {
        return null;
    }

    return props.months % 12 === 0
        ? `${props.months / 12} year${props.months === 12 ? '' : 's'}`
        : `${props.months} months`;
});

function submit(): void {
    form.transform((data) => ({
        _method: 'put',
        done_on: data.not_needed ? null : data.done_on || null,
        expires_on: data.not_needed ? null : data.expires_on || null,
        reference: data.reference.trim() || null,
        notes: data.notes.trim() || null,
        not_needed: data.not_needed,
        ...(data.contact_id ? { contact_id: data.contact_id } : {}),
        ...(data.file ? { file: data.file } : {}),
    })).post(
        update.url({ property: props.propertySlug, type: props.item.type }),
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => (open.value = false),
        },
    );
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button :variant="variant" size="sm" class="min-h-10">{{
                label
            }}</Button>
        </DialogTrigger>
        <DialogContent class="max-h-[92svh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="text-xl">{{ item.label }}</DialogTitle>
                <DialogDescription class="text-base">
                    {{ propertyName }}.<template v-if="lasts">
                        It lasts {{ lasts }}.</template
                    ><template v-if="who"> Done by: {{ who }}.</template>
                </DialogDescription>
            </DialogHeader>
            <form
                :id="`compliance-${item.type}`"
                class="space-y-4"
                @submit.prevent="submit"
            >
                <FormCheck
                    v-if="!item.required"
                    v-model="form.not_needed"
                    label="Not needed for this home"
                    hint="For example, no gas supply or no licence scheme here."
                />
                <template v-if="!form.not_needed">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <FormText
                            v-model="form.done_on"
                            label="Date done"
                            type="date"
                            :max="today()"
                            :error="form.errors.done_on"
                        />
                        <FormText
                            v-model="form.expires_on"
                            label="Runs out on"
                            type="date"
                            optional
                            :hint="
                                lasts
                                    ? 'Leave empty to work it out from the date done.'
                                    : null
                            "
                            :error="form.errors.expires_on"
                        />
                    </div>
                    <FormText
                        v-model="form.reference"
                        label="Certificate number"
                        optional
                        :maxlength="120"
                        :error="form.errors.reference"
                    />
                    <FormSelect
                        v-if="contacts.length"
                        v-model="form.contact_id"
                        label="Who did it?"
                        optional
                        :options="
                            contacts.map((c) => ({
                                value: c.id,
                                label: c.trade
                                    ? `${c.name} (${c.trade})`
                                    : c.name,
                            }))
                        "
                        placeholder="Keep as it is"
                        :error="form.errors.contact_id"
                    />
                    <div class="space-y-1.5">
                        <label
                            :for="`compliance-file-${item.type}`"
                            class="font-medium"
                        >
                            A copy of the certificate
                            <span class="font-normal text-muted-foreground"
                                >(optional)</span
                            >
                        </label>
                        <input
                            :id="`compliance-file-${item.type}`"
                            type="file"
                            accept=".pdf,image/*"
                            class="block w-full text-sm file:mr-3 file:min-h-10 file:rounded-lg file:border file:border-border file:bg-background file:px-4 file:font-medium"
                            @change="
                                form.file =
                                    ($event.target as HTMLInputElement)
                                        .files?.[0] ?? null
                            "
                        />
                        <p
                            v-if="form.errors.file"
                            class="text-sm font-medium text-destructive"
                        >
                            {{ form.errors.file }}
                        </p>
                    </div>
                </template>
                <FormText
                    v-model="form.notes"
                    label="Notes"
                    optional
                    :maxlength="500"
                    :error="form.errors.notes"
                />
            </form>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" class="min-h-11">Cancel</Button>
                </DialogClose>
                <Button
                    type="submit"
                    :form="`compliance-${item.type}`"
                    class="min-h-11"
                    :disabled="form.processing"
                    >Save</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
