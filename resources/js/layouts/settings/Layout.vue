<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BellRing, KeyRound, SunMoon, UserRound } from '@lucide/vue';
import { useActivePath } from '@/composables/useActivePath';
import { edit as editAlerts } from '@/routes/alerts';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

const { isActive } = useActivePath();
const items = [
    { title: 'Your details', href: editProfile.url(), icon: UserRound },
    { title: 'Text alerts', href: editAlerts.url(), icon: BellRing },
    { title: 'Password and sign in', href: editSecurity.url(), icon: KeyRound },
    { title: 'Light or dark', href: editAppearance.url(), icon: SunMoon },
];
</script>

<template>
    <div>
        <div class="mb-8 space-y-1.5">
            <h1
                class="font-display text-[2.1rem] leading-tight font-semibold text-tyrian-800 sm:text-[2.5rem] dark:text-white"
            >
                Your account
            </h1>
            <p class="text-muted-foreground">
                Your details, text alerts and how you sign in.
            </p>
        </div>

        <div class="flex flex-col gap-8 lg:flex-row lg:gap-12">
            <nav aria-label="Account" class="lg:w-60 lg:shrink-0">
                <ul class="flex gap-1.5 overflow-x-auto pb-1 lg:flex-col">
                    <li v-for="item in items" :key="item.href">
                        <Link
                            :href="item.href"
                            class="flex min-h-11 items-center gap-2.5 rounded-lg px-3 font-medium whitespace-nowrap hover:bg-accent aria-[current=page]:bg-tyrian-100 aria-[current=page]:text-tyrian-800 dark:aria-[current=page]:bg-tyrian-900 dark:aria-[current=page]:text-white"
                            :aria-current="
                                isActive(item.href) ? 'page' : undefined
                            "
                        >
                            <component
                                :is="item.icon"
                                class="size-4.5"
                                aria-hidden="true"
                            />
                            {{ item.title }}
                        </Link>
                    </li>
                </ul>
            </nav>
            <div class="min-w-0 flex-1">
                <section class="max-w-2xl space-y-12">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
