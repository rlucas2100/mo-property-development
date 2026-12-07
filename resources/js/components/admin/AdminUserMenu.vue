<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BellRing,
    ExternalLink,
    KeyRound,
    LogOut,
    UserRound,
} from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { initials } from '@/lib/format';
import { home, logout } from '@/routes';
import { edit as alerts } from '@/routes/alerts';
import { edit as profile } from '@/routes/profile';
import { edit as security } from '@/routes/security';

const page = usePage();
const user = computed(() => page.props.auth.user);
const roleNames: Record<string, string> = {
    owner: 'Owner',
    manager: 'Manager',
    helper: 'Helper',
    viewer: 'Can view money',
};
const role = computed(
    () => roleNames[user.value?.roles?.[0] ?? ''] ?? 'Team member',
);
</script>

<template>
    <DropdownMenu v-if="user">
        <DropdownMenuTrigger as-child>
            <Button
                variant="ghost"
                class="h-11 gap-2 px-2"
                aria-label="Your account"
            >
                <span
                    class="flex size-8 items-center justify-center rounded-full bg-tyrian-700 text-sm font-semibold text-white"
                    aria-hidden="true"
                    >{{ initials(user.name) }}</span
                >
                <span class="hidden text-left leading-tight md:block">
                    <span class="block text-sm font-medium">{{
                        user.firstName
                    }}</span>
                </span>
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-64">
            <DropdownMenuLabel class="font-normal">
                <span class="block font-semibold">{{ user.name }}</span>
                <span class="block text-sm text-muted-foreground">{{
                    role
                }}</span>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuItem as-child class="min-h-10">
                <Link :href="profile.url()"><UserRound /> Your details</Link>
            </DropdownMenuItem>
            <DropdownMenuItem as-child class="min-h-10">
                <Link :href="alerts.url()"><BellRing /> Text alerts</Link>
            </DropdownMenuItem>
            <DropdownMenuItem as-child class="min-h-10">
                <Link :href="security.url()"
                    ><KeyRound /> Password and sign in</Link
                >
            </DropdownMenuItem>
            <DropdownMenuItem as-child class="min-h-10">
                <a :href="home.url()" target="_blank" rel="noopener"
                    ><ExternalLink /> View the website</a
                >
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem as-child class="min-h-10">
                <Link
                    :href="logout.url()"
                    method="post"
                    as="button"
                    class="w-full"
                    @click="router.flushAll()"
                    ><LogOut /> Sign out</Link
                >
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
