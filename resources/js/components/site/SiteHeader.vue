<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, Phone } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import BrandName from '@/components/brand/BrandName.vue';
import ReadingPanel from '@/components/ReadingPanel.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useActivePath } from '@/composables/useActivePath';
import { telUrl } from '@/lib/contact';
import { about, landlords, london, shortStays, surrey } from '@/routes';
import { create as enquire } from '@/routes/enquiries';
import { index as homes } from '@/routes/properties';
import { help as tenantsHelp } from '@/routes/tenants';

const page = usePage();
const { isActive } = useActivePath();
const open = ref(false);

const links = computed(() => [
    { label: 'Homes', href: homes.url() },
    { label: 'Short stays', href: shortStays.url() },
    { label: 'London', href: london.url() },
    { label: 'Surrey', href: surrey.url() },
    { label: 'Tenants', href: tenantsHelp.url() },
    // Letting and managing other landlords' homes, while it's switched on in Settings.
    ...(page.props.site?.agency
        ? [{ label: 'Landlords', href: landlords.url() }]
        : []),
    { label: 'About us', href: about.url() },
]);
const phone = computed(() => page.props.site?.phone);
const phoneUrl = computed(() => telUrl(phone.value));

watch(
    () => page.url,
    () => (open.value = false),
);
</script>

<template>
    <header
        class="sticky top-0 z-40 border-b border-border/80 bg-background/92 backdrop-blur-md supports-[backdrop-filter]:bg-background/80 print:static"
    >
        <div
            class="mx-auto flex h-[4.25rem] max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8"
        >
            <BrandName />

            <nav
                aria-label="Main"
                class="ml-4 hidden items-center gap-0.5 lg:flex xl:ml-8 xl:gap-1"
            >
                <Link
                    v-for="link in links"
                    :key="link.href"
                    :href="link.href"
                    class="relative rounded-md px-2 py-2 text-[0.95rem] font-medium whitespace-nowrap text-foreground/80 transition-colors hover:text-tyrian-700 aria-[current=page]:text-tyrian-800 aria-[current=page]:after:absolute aria-[current=page]:after:inset-x-2 aria-[current=page]:after:-bottom-[0.9rem] aria-[current=page]:after:h-0.5 aria-[current=page]:after:bg-gold-400 xl:px-3 xl:aria-[current=page]:after:inset-x-3 dark:hover:text-white dark:aria-[current=page]:text-white"
                    :aria-current="isActive(link.href) ? 'page' : undefined"
                    >{{ link.label }}</Link
                >
            </nav>

            <div class="ml-auto flex items-center gap-1 sm:gap-2">
                <ReadingPanel />
                <Button as-child class="hidden min-h-11 px-5 sm:inline-flex">
                    <Link :href="enquire.url()">Enquire</Link>
                </Button>

                <Sheet v-model:open="open">
                    <SheetTrigger as-child>
                        <Button
                            variant="ghost"
                            size="icon"
                            class="size-11 lg:hidden"
                            aria-label="Open the menu"
                        >
                            <Menu class="size-6" />
                        </Button>
                    </SheetTrigger>
                    <SheetContent class="w-full sm:max-w-sm">
                        <SheetHeader>
                            <SheetTitle class="sr-only">Menu</SheetTitle>
                            <SheetDescription class="sr-only"
                                >Pages on this website</SheetDescription
                            >
                            <BrandName small />
                        </SheetHeader>
                        <nav aria-label="Main" class="flex flex-col px-2">
                            <Link
                                v-for="link in links"
                                :key="link.href"
                                :href="link.href"
                                class="rounded-lg px-3 py-3 text-lg font-medium hover:bg-accent aria-[current=page]:bg-accent aria-[current=page]:text-tyrian-800 dark:aria-[current=page]:text-white"
                                :aria-current="
                                    isActive(link.href) ? 'page' : undefined
                                "
                                >{{ link.label }}</Link
                            >
                        </nav>
                        <div class="mt-auto space-y-3 p-4">
                            <Button as-child class="min-h-12 w-full text-base">
                                <Link :href="enquire.url()">Enquire</Link>
                            </Button>
                            <Button
                                v-if="phoneUrl"
                                as-child
                                variant="outline"
                                class="min-h-12 w-full text-base"
                            >
                                <a :href="phoneUrl"
                                    ><Phone /> Call {{ phone }}</a
                                >
                            </Button>
                        </div>
                    </SheetContent>
                </Sheet>
            </div>
        </div>
    </header>
</template>
