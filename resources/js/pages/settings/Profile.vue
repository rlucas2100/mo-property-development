<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const page = usePage();
const user = computed(() => page.props.auth.user!);
</script>

<template>
    <Head title="Your details" />

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Your details"
            description="Your name is shown to the rest of the team. Your email is how you sign in."
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name" class="text-base">Name</Label>
                <Input
                    id="name"
                    class="h-11 text-base"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email" class="text-base">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    class="h-11 text-base"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                />
                <InputError :message="errors.email" />
            </div>

            <Button
                :disabled="processing"
                class="min-h-11 px-6"
                data-test="update-profile-button"
                >Save my details</Button
            >
        </Form>
    </div>
</template>
