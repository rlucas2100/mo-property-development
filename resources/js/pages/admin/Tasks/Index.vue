<script setup lang="ts">
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { CircleCheck, ListTodo, Plus, RotateCcw } from '@lucide/vue';
import { computed, ref } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import EmptyState from '@/components/admin/EmptyState.vue';
import FilterTabs from '@/components/admin/FilterTabs.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import Panel from '@/components/admin/Panel.vue';
import { Button } from '@/components/ui/button';
import { date, relative, today } from '@/lib/format';
import { clean } from '@/lib/forms';
import { destroy, store, update } from '@/routes/admin/tasks';
import type { HomeOption, UserOption } from '@/types';

type TaskRow = {
    id: number;
    title: string;
    details: string | null;
    due_on: string | null;
    done: boolean;
    doneAt: string | null;
    auto: boolean;
    assigned_to: number | null;
    assignee: string | null;
    about: { label: string; url: string } | null;
};

defineProps<{
    groups: { key: string; label: string; items: TaskRow[] }[];
    done: TaskRow[];
    show: 'mine' | 'all';
    users: UserOption[];
    homes: HomeOption[];
}>();

/* Anyone who can change something (not a read-only viewer, such as an accountant) can change jobs. The server checks the same. */
const page = usePage();
const canChange = computed(() =>
    (page.props.auth?.user?.can ?? []).some((permission: string) =>
        permission.startsWith('manage '),
    ),
);

const adding = ref(false);
const form = useForm({
    title: '',
    details: '',
    due_on: today(),
    assigned_to: null as number | null,
    about_id: null as number | null,
});

function add(): void {
    form.transform((data) => ({
        ...clean(data),
        about_type: data.about_id ? 'property' : null,
    })).post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            adding.value = false;
        },
    });
}

function setDone(task: TaskRow, done: boolean): void {
    router.put(update.url(task.id), { done }, { preserveScroll: true });
}
</script>

<template>
    <PageHeader
        title="Jobs to do"
        description="Your own reminders, plus jobs added for you: certificates to renew, rent to chase and cleans after stays."
    >
        <template v-if="canChange" #actions>
            <Button class="min-h-11" @click="adding = !adding"
                ><Plus /> Add a job</Button
            >
        </template>
    </PageHeader>

    <div class="space-y-6">
        <Panel v-if="adding" title="Add a job">
            <form class="space-y-4" @submit.prevent="add">
                <FormText
                    v-model="form.title"
                    label="What needs doing?"
                    :maxlength="200"
                    :error="form.errors.title"
                />
                <div class="grid gap-4 sm:grid-cols-3">
                    <FormText
                        v-model="form.due_on"
                        label="By when?"
                        type="date"
                        optional
                        :error="form.errors.due_on"
                    />
                    <FormSelect
                        v-model="form.assigned_to"
                        label="Who?"
                        optional
                        :options="
                            users.map((u) => ({ value: u.id, label: u.name }))
                        "
                        placeholder="Anyone"
                        :error="form.errors.assigned_to"
                    />
                    <FormSelect
                        v-model="form.about_id"
                        label="Which home?"
                        optional
                        :options="
                            homes.map((h) => ({ value: h.id, label: h.name }))
                        "
                        placeholder="Not about one home"
                    />
                </div>
                <FormTextarea
                    v-model="form.details"
                    label="More details"
                    optional
                    :rows="3"
                    :maxlength="5000"
                    :error="form.errors.details"
                />
                <div class="flex gap-2">
                    <Button
                        type="submit"
                        class="min-h-11"
                        :disabled="form.processing"
                        >Add job</Button
                    >
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        @click="adding = false"
                        >Cancel</Button
                    >
                </div>
            </form>
        </Panel>

        <FilterTabs
            :options="[
                { value: null, label: 'Everyone’s' },
                { value: 'mine', label: 'Mine and unassigned' },
            ]"
            :current="show === 'mine' ? 'mine' : null"
            param="show"
            label="Whose jobs"
        />

        <section
            v-for="group in groups"
            :key="group.key"
            :aria-labelledby="`group-${group.key}`"
        >
            <h2
                :id="`group-${group.key}`"
                class="mb-3 text-lg font-semibold"
                :class="group.key === 'overdue' ? 'text-bad' : ''"
            >
                {{ group.label }}
                <span class="font-normal text-muted-foreground"
                    >({{ group.items.length }})</span
                >
            </h2>
            <ul
                class="divide-y divide-border rounded-xl border border-border bg-card"
            >
                <li
                    v-for="task in group.items"
                    :key="task.id"
                    class="flex items-start gap-4 px-5 py-4"
                >
                    <Button
                        v-if="canChange"
                        variant="outline"
                        size="icon"
                        class="mt-0.5 size-10 shrink-0 rounded-full"
                        :aria-label="`Mark done: ${task.title}`"
                        @click="setDone(task, true)"
                    >
                        <CircleCheck class="text-muted-foreground" />
                    </Button>
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ task.title }}</p>
                        <p
                            v-if="task.details"
                            class="mt-1 whitespace-pre-line text-muted-foreground"
                        >
                            {{ task.details }}
                        </p>
                        <p
                            class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-sm text-muted-foreground"
                        >
                            <span
                                v-if="task.due_on"
                                :class="
                                    group.key === 'overdue'
                                        ? 'font-medium text-bad'
                                        : ''
                                "
                                >Due
                                {{ date(task.due_on, 'shortWeekday') }}</span
                            >
                            <span v-if="task.assignee"
                                >For {{ task.assignee }}</span
                            >
                            <Link
                                v-if="task.about"
                                :href="task.about.url"
                                class="font-medium text-primary underline underline-offset-4"
                                >{{ task.about.label }}</Link
                            >
                            <span v-if="task.auto">Added for you</span>
                        </p>
                    </div>
                    <ConfirmButton
                        v-if="canChange && !task.auto"
                        :href="destroy.url(task.id)"
                        method="delete"
                        :title="`Delete '${task.title}'?`"
                        confirm-label="Delete"
                        variant="ghost"
                        size="sm"
                        danger
                        label="Delete"
                    />
                </li>
            </ul>
        </section>

        <EmptyState
            v-if="!groups.length"
            :icon="ListTodo"
            title="Nothing to do"
            description="All caught up. New jobs appear here as they come up."
        />

        <Panel v-if="done.length" title="Done in the last two weeks">
            <ul class="divide-y divide-border">
                <li
                    v-for="task in done"
                    :key="task.id"
                    class="flex flex-wrap items-center justify-between gap-3 py-3"
                >
                    <span class="min-w-0">
                        <span
                            class="block text-muted-foreground line-through decoration-1"
                            >{{ task.title }}</span
                        >
                        <span class="block text-sm text-muted-foreground"
                            >Done {{ relative(task.doneAt) }}</span
                        >
                    </span>
                    <Button
                        v-if="canChange"
                        variant="ghost"
                        size="sm"
                        class="min-h-10"
                        @click="setDone(task, false)"
                        ><RotateCcw /> Not done</Button
                    >
                </li>
            </ul>
        </Panel>
    </div>
</template>
