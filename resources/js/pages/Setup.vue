<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormText from '@/components/admin/form/FormText.vue';
import { Button } from '@/components/ui/button';
import { store } from '@/routes/setup';

defineOptions({
    layout: {
        title: 'Set up the website',
        description: 'Create the owner account. You only do this once.',
    },
});

defineProps<{
    needsCode: boolean;
    codeMissing: boolean;
    passwordRules: string;
}>();

const form = useForm({
    code: '',
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    content: true,
    sample: false,
});

function submit(): void {
    form.post(store.url(), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Set up the website" />

    <p
        v-if="codeMissing"
        role="alert"
        class="mb-6 rounded-xl border border-warn/30 bg-warn-soft px-4 py-3 text-warn"
    >
        Add a <code class="font-semibold">SETUP_CODE</code> line to the
        <code class="font-semibold">.env</code> file on the server first, then
        refresh this page.
    </p>

    <form class="grid gap-5" @submit.prevent="submit">
        <FormText
            v-if="needsCode"
            v-model="form.code"
            label="Setup code"
            hint="The SETUP_CODE from the .env file on the server."
            autocomplete="off"
            :error="form.errors.code"
        />
        <FormText
            v-model="form.name"
            label="Your name"
            autocomplete="name"
            :error="form.errors.name"
        />
        <FormText
            v-model="form.email"
            label="Email address"
            type="email"
            inputmode="email"
            autocomplete="username"
            hint="You'll use this to sign in."
            :error="form.errors.email"
        />
        <FormText
            v-model="form.password"
            label="Password"
            type="password"
            autocomplete="new-password"
            hint="Use a long password you don't use anywhere else. Three random words work well."
            :error="form.errors.password"
        />
        <FormText
            v-model="form.password_confirmation"
            label="Type the password again"
            type="password"
            autocomplete="new-password"
            :error="form.errors.password_confirmation"
        />

        <fieldset class="space-y-1 rounded-xl border border-border bg-card p-4">
            <legend class="px-1 font-semibold">To start with</legend>
            <FormCheck
                v-model="form.content"
                label="Add the homes and areas"
                hint="The four homes, their rooms, and the guides to Clapham Junction and the Surrey Hills. You can change everything later."
            />
            <FormCheck
                v-model="form.sample"
                label="Add made-up tenants and messages to try things out"
                hint="Clearly marked as samples, and removed with one button in Settings."
            />
        </fieldset>

        <Button
            type="submit"
            class="min-h-12 text-base"
            :disabled="form.processing || codeMissing"
        >
            {{
                form.processing
                    ? 'Setting up, this can take a minute'
                    : 'Create my account'
            }}
        </Button>
    </form>
</template>
