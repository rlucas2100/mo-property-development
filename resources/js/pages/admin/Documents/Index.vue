<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { FileText, FolderOpen, Upload } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Pagination from '@/components/admin/Pagination.vue';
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
import { useFilters } from '@/composables/useFilters';
import { date } from '@/lib/format';
import { errorFor } from '@/lib/forms';
import { fieldClass } from '@/lib/ui';
import { destroy, index, store } from '@/routes/admin/documents';
import type { HomeOption, Option, Paginated, TenancyOption } from '@/types';

type DocumentRow = {
    id: number;
    title: string;
    category: string;
    categoryLabel: string;
    name: string | null;
    mime: string;
    size: number;
    url: string;
    created_at: string | null;
    about: string | null;
    uploadedBy: string | null;
};

const props = defineProps<{
    documents: Paginated<DocumentRow>;
    filters: { category: string | null; q: string };
    categories: Option[];
    homes: HomeOption[];
    tenancies: TenancyOption[];
}>();

const filters = useFilters(() => index.url(), {
    category: props.filters.category,
    q: props.filters.q,
});

function size(bytes: number): string {
    return bytes >= 1_048_576
        ? `${(bytes / 1_048_576).toFixed(1)} MB`
        : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

const open = ref(false);
const form = useForm({
    file: null as File | null,
    title: '',
    category: 'other',
    about: '',
});

function submit(): void {
    form.transform((data) => {
        const [type, id] = data.about ? data.about.split(':') : [null, null];

        return {
            file: data.file,
            title: data.title.trim() || null,
            category: data.category,
            owner_type: type,
            owner_id: id ? Number(id) : null,
        };
    }).post(store.url(), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <PageHeader
        title="Documents"
        description="Agreements, certificates, ID checks, letters and receipts, kept privately in one place."
    >
        <template #actions>
            <Dialog v-model:open="open">
                <DialogTrigger as-child>
                    <Button class="min-h-11"><Upload /> Add a document</Button>
                </DialogTrigger>
                <DialogContent
                    class="max-h-[92svh] overflow-y-auto sm:max-w-lg"
                >
                    <DialogHeader>
                        <DialogTitle class="text-xl"
                            >Add a document</DialogTitle
                        >
                        <DialogDescription class="text-base"
                            >A PDF, a photo, or a Word or Excel file, up to 20
                            MB. Only people who sign in here can open
                            it.</DialogDescription
                        >
                    </DialogHeader>
                    <form
                        id="document-form"
                        class="space-y-4"
                        @submit.prevent="submit"
                    >
                        <div class="space-y-1.5">
                            <label for="document-file" class="font-medium"
                                >File</label
                            >
                            <input
                                id="document-file"
                                type="file"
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
                        <FormText
                            v-model="form.title"
                            label="Name"
                            optional
                            hint="Leave empty to use the file's name."
                            :maxlength="200"
                            :error="form.errors.title"
                        />
                        <FormSelect
                            v-model="form.category"
                            label="What is it?"
                            :options="categories"
                            :error="form.errors.category"
                        />
                        <div class="space-y-1.5">
                            <label for="document-about" class="font-medium"
                                >Who or what is it for?
                                <span class="font-normal text-muted-foreground"
                                    >(optional)</span
                                ></label
                            >
                            <select
                                id="document-about"
                                v-model="form.about"
                                :class="fieldClass"
                            >
                                <option value="">Nothing in particular</option>
                                <optgroup label="Homes">
                                    <option
                                        v-for="h in homes"
                                        :key="`p${h.id}`"
                                        :value="`property:${h.id}`"
                                    >
                                        {{ h.name }}
                                    </option>
                                </optgroup>
                                <optgroup label="Tenancies">
                                    <option
                                        v-for="t in tenancies"
                                        :key="`t${t.id}`"
                                        :value="`tenancy:${t.id}`"
                                    >
                                        {{ t.label }}
                                    </option>
                                </optgroup>
                            </select>
                            <p
                                v-if="
                                    errorFor(
                                        form.errors,
                                        'owner_id',
                                        'owner_type',
                                    )
                                "
                                class="text-sm font-medium text-destructive"
                            >
                                {{
                                    errorFor(
                                        form.errors,
                                        'owner_id',
                                        'owner_type',
                                    )
                                }}
                            </p>
                        </div>
                    </form>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button variant="outline" class="min-h-11"
                                >Cancel</Button
                            >
                        </DialogClose>
                        <Button
                            type="submit"
                            form="document-form"
                            class="min-h-11"
                            :disabled="form.processing || !form.file"
                        >
                            {{
                                form.processing ? 'Uploading' : 'Save document'
                            }}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </template>
    </PageHeader>

    <div class="space-y-5">
        <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_16rem]">
            <FormText
                v-model="filters.q"
                label="Search documents"
                sr-label
                type="search"
                placeholder="Search by name"
            />
            <FormSelect
                v-model="filters.category"
                label="Kind"
                sr-label
                :options="categories"
                placeholder="All kinds"
            />
        </div>

        <ul
            v-if="documents.data.length"
            class="divide-y divide-border rounded-xl border border-border bg-card"
        >
            <li
                v-for="doc in documents.data"
                :key="doc.id"
                class="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
            >
                <a
                    :href="doc.url"
                    target="_blank"
                    rel="noopener"
                    class="group flex min-w-0 items-start gap-3"
                >
                    <FileText
                        class="mt-1 size-5 shrink-0 text-tyrian-600 dark:text-tyrian-300"
                        aria-hidden="true"
                    />
                    <span class="min-w-0">
                        <span
                            class="block font-medium text-primary group-hover:underline group-hover:underline-offset-4"
                            >{{ doc.title }}</span
                        >
                        <span class="block text-sm text-muted-foreground">
                            {{
                                [
                                    doc.categoryLabel,
                                    doc.about,
                                    doc.created_at
                                        ? `added ${date(doc.created_at, 'short')}`
                                        : null,
                                    size(doc.size),
                                ]
                                    .filter(Boolean)
                                    .join(', ')
                            }}
                        </span>
                    </span>
                </a>
                <ConfirmButton
                    :href="destroy.url(doc.id)"
                    method="delete"
                    :title="`Delete ${doc.title}?`"
                    description="The file is deleted for good."
                    confirm-label="Delete"
                    variant="ghost"
                    size="sm"
                    danger
                    label="Delete"
                />
            </li>
        </ul>
        <EmptyState
            v-else
            :icon="FolderOpen"
            :title="
                filters.q || filters.category
                    ? 'No documents match'
                    : 'No documents yet'
            "
            description="Keep tenancy agreements, certificates and ID checks here so they're easy to find when you need them."
        />

        <Pagination
            :links="documents.links"
            :from="documents.from"
            :to="documents.to"
            :total="documents.total"
        />
    </div>
</template>
