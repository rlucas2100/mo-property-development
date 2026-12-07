<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { home } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Sign in',
        description: 'For the family and the team who look after the homes.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Sign in" />

    <p
        v-if="status"
        role="status"
        class="mb-6 rounded-lg bg-good-soft px-4 py-3 font-medium text-good"
    >
        {{ status }}
    </p>

    <PasskeyVerify />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="grid gap-6"
    >
        <div class="grid gap-2">
            <Label for="email" class="text-base">Email address</Label>
            <Input
                id="email"
                type="email"
                name="email"
                required
                v-focus
                autocomplete="username webauthn"
                class="h-12 text-base"
            />
            <InputError :message="errors.email" />
        </div>

        <div class="grid gap-2">
            <div class="flex items-center justify-between gap-4">
                <Label for="password" class="text-base">Password</Label>
                <TextLink
                    v-if="canResetPassword"
                    :href="request()"
                    class="text-sm"
                >
                    Forgotten it?
                </TextLink>
            </div>
            <PasswordInput
                id="password"
                name="password"
                required
                autocomplete="current-password"
                class="h-12 text-base"
            />
            <InputError :message="errors.password" />
        </div>

        <Label
            for="remember"
            class="flex min-h-11 items-center gap-3 text-base"
        >
            <Checkbox id="remember" name="remember" class="size-5" />
            <span>Keep me signed in on this device</span>
        </Label>

        <Button
            type="submit"
            class="h-12 w-full text-base"
            :disabled="processing"
            data-test="login-button"
        >
            <Spinner v-if="processing" />
            Sign in
        </Button>

        <p class="text-sm text-muted-foreground">
            New to the team? Ask the owner to add you under People.
            <TextLink :href="home()">Back to the website</TextLink>
        </p>
    </Form>
</template>
