<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Copy, KeyRound, Pencil, ShieldCheck, UserPlus } from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';
import ConfirmButton from '@/components/admin/ConfirmButton.vue';
import FormText from '@/components/admin/form/FormText.vue';
import PageHeader from '@/components/admin/PageHeader.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { copyText } from '@/lib/clipboard';
import { initials, relative } from '@/lib/format';
import { clean } from '@/lib/forms';
import { destroy, store, update } from '@/routes/admin/users';

type UserRow = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: string | null;
    twoFactor: boolean;
    lastSeenAt: string | null;
    isYou: boolean;
};

const props = defineProps<{
    users: UserRow[];
    roles: { value: string; label: string; hint: string }[];
}>();

const roleLabel = (role: string | null) =>
    props.roles.find((r) => r.value === role)?.label ?? 'No access';

/* Add or change someone. */
const open = ref(false);
const editing = ref<UserRow | null>(null);
const form = useForm({ name: '', email: '', phone: '', role: 'viewer' });

function startAdding(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    open.value = true;
}

function startEditing(user: UserRow): void {
    editing.value = user;
    form.clearErrors();
    form.name = user.name;
    form.email = user.email;
    form.phone = user.phone ?? '';
    form.role = user.role ?? 'viewer';
    open.value = true;
}

function submit(): void {
    const send = form.transform((data) => clean(data));
    const done = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (editing.value) {
        send.put(update.url(editing.value.id), done);
    } else {
        send.post(store.url(), done);
    }
}

/* A new password is shown once, straight after it's made. */
const newPassword = ref<{
    name: string;
    email: string;
    password: string;
} | null>(null);
const stop = router.on('flash', (event) => {
    const flash = (event as CustomEvent).detail?.flash as
        | { newPassword?: { name: string; email: string; password: string } }
        | undefined;

    if (flash?.newPassword) {
        newPassword.value = flash.newPassword;
    }
});
onBeforeUnmount(stop);
</script>

<template>
    <PageHeader
        title="People who can sign in"
        description="Who can use the admin, and what each person can see and change."
    >
        <template #actions>
            <Button class="min-h-11" @click="startAdding"
                ><UserPlus /> Add someone</Button
            >
        </template>
    </PageHeader>

    <div class="space-y-6">
        <ul
            class="divide-y divide-border rounded-xl border border-border bg-card"
        >
            <li
                v-for="user in users"
                :key="user.id"
                class="flex flex-wrap items-center justify-between gap-4 px-5 py-4"
            >
                <div class="flex min-w-0 items-center gap-4">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-full bg-tyrian-100 font-semibold text-tyrian-800 dark:bg-tyrian-800 dark:text-tyrian-100"
                        aria-hidden="true"
                    >
                        {{ initials(user.name) }}
                    </span>
                    <div class="min-w-0">
                        <p class="font-semibold">
                            {{ user.name
                            }}<span
                                v-if="user.isYou"
                                class="font-normal text-muted-foreground"
                            >
                                (you)</span
                            >
                        </p>
                        <p class="text-sm break-all text-muted-foreground">
                            {{ user.email }}
                        </p>
                        <p
                            class="mt-1 flex flex-wrap items-center gap-2 text-sm"
                        >
                            <StatusBadge
                                :label="roleLabel(user.role)"
                                :tone="
                                    user.role === 'owner' ? 'brand' : 'neutral'
                                "
                            />
                            <span
                                v-if="user.twoFactor"
                                class="inline-flex items-center gap-1 text-good"
                            >
                                <ShieldCheck
                                    class="size-4"
                                    aria-hidden="true"
                                />
                                Two-step sign-in on
                            </span>
                            <span v-else class="text-warn"
                                >Two-step sign-in off</span
                            >
                            <span class="text-muted-foreground">{{
                                user.lastSeenAt
                                    ? `Last here ${relative(user.lastSeenAt)}`
                                    : 'Not signed in yet'
                            }}</span>
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1">
                    <Button
                        variant="ghost"
                        size="sm"
                        class="min-h-10"
                        @click="startEditing(user)"
                        ><Pencil /> Change</Button
                    >
                    <ConfirmButton
                        v-if="!user.isYou"
                        :href="update.url(user.id)"
                        method="put"
                        :data="{ reset_password: true }"
                        :title="`Make a new password for ${user.name}?`"
                        description="Their old password stops working. You'll see the new one once, to send them."
                        confirm-label="Make a new password"
                        variant="ghost"
                        size="sm"
                    >
                        <KeyRound /> New password
                    </ConfirmButton>
                    <ConfirmButton
                        v-if="!user.isYou"
                        :href="destroy.url(user.id)"
                        method="delete"
                        :title="`Stop ${user.name} signing in?`"
                        description="They can no longer sign in. What they added is kept."
                        confirm-label="Remove"
                        variant="ghost"
                        size="sm"
                        danger
                        label="Remove"
                    />
                </div>
            </li>
        </ul>

        <section
            aria-labelledby="roles-heading"
            class="rounded-xl border border-border bg-card p-5"
        >
            <h2 id="roles-heading" class="text-lg font-semibold">
                What each role can do
            </h2>
            <dl class="mt-3 grid gap-4 md:grid-cols-2">
                <div v-for="role in roles" :key="role.value">
                    <dt class="font-medium">{{ role.label }}</dt>
                    <dd class="text-muted-foreground">{{ role.hint }}</dd>
                </div>
            </dl>
        </section>
    </div>

    <Dialog v-model:open="open">
        <DialogContent class="max-h-[92svh] overflow-y-auto sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="text-xl">{{
                    editing ? `Change ${editing.name}` : 'Add someone'
                }}</DialogTitle>
                <DialogDescription class="text-base">
                    {{
                        editing
                            ? 'Their name, email and what they can do.'
                            : "They'll get a password to sign in with. You'll see it once, to send them."
                    }}
                </DialogDescription>
            </DialogHeader>
            <form id="user-form" class="space-y-4" @submit.prevent="submit">
                <FormText
                    v-model="form.name"
                    label="Name"
                    :maxlength="120"
                    autocomplete="off"
                    :error="form.errors.name"
                />
                <FormText
                    v-model="form.email"
                    label="Email"
                    type="email"
                    inputmode="email"
                    autocomplete="off"
                    :error="form.errors.email"
                />
                <FormText
                    v-model="form.phone"
                    label="Mobile"
                    type="tel"
                    inputmode="tel"
                    optional
                    hint="For text alerts. They confirm it on their own Alerts page."
                    autocomplete="off"
                    :error="form.errors.phone"
                />
                <ChoiceGroup
                    v-model="form.role"
                    legend="What can they do?"
                    :options="roles"
                />
                <p
                    v-if="form.errors.role"
                    class="text-sm font-medium text-destructive"
                >
                    {{ form.errors.role }}
                </p>
            </form>
            <DialogFooter class="gap-2">
                <DialogClose as-child>
                    <Button variant="outline" class="min-h-11">Cancel</Button>
                </DialogClose>
                <Button
                    type="submit"
                    form="user-form"
                    class="min-h-11"
                    :disabled="form.processing"
                    >{{ editing ? 'Save' : 'Add them' }}</Button
                >
            </DialogFooter>
        </DialogContent>
    </Dialog>

    <Dialog
        :open="newPassword !== null"
        @update:open="(value) => !value && (newPassword = null)"
    >
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle class="text-xl"
                    >Password for {{ newPassword?.name }}</DialogTitle
                >
                <DialogDescription class="text-base">
                    Send it to them privately, for example by text. This is the
                    only time it's shown. They can change it after signing in.
                </DialogDescription>
            </DialogHeader>
            <dl class="space-y-3">
                <div>
                    <dt class="text-sm text-muted-foreground">Email</dt>
                    <dd class="font-medium break-all">
                        {{ newPassword?.email }}
                    </dd>
                </div>
                <div>
                    <dt class="text-sm text-muted-foreground">Password</dt>
                    <dd
                        class="tabular rounded-lg bg-muted px-3 py-2 text-lg font-semibold tracking-wide break-all"
                    >
                        {{ newPassword?.password }}
                    </dd>
                </div>
            </dl>
            <DialogFooter class="gap-2">
                <Button
                    variant="outline"
                    class="min-h-11"
                    @click="
                        newPassword &&
                        copyText(newPassword.password, 'Password copied.')
                    "
                    ><Copy /> Copy password</Button
                >
                <DialogClose as-child>
                    <Button class="min-h-11">Done</Button>
                </DialogClose>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
