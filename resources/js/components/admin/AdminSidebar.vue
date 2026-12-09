<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import {
    BedDouble,
    CalendarCheck,
    CalendarDays,
    ChartLine,
    Contact,
    FileText,
    House,
    Inbox,
    ListTodo,
    MessageSquareText,
    PoundSterling,
    Receipt,
    Scale,
    Settings,
    ShieldCheck,
    Store,
    Sun,
    UserCog,
    Users,
    Wrench,
} from '@lucide/vue';
import { computed } from 'vue';
import BrandMark from '@/components/brand/BrandMark.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
} from '@/components/ui/sidebar';
import { useActivePath } from '@/composables/useActivePath';
import { useCan } from '@/composables/useCan';
import admin from '@/routes/admin';
import type { Badges } from '@/types';

type Item = {
    label: string;
    href: string;
    icon: LucideIcon;
    permission?: string;
    badge?: keyof Badges;
    exact?: boolean;
};

const page = usePage();
const can = useCan();
const { isActive } = useActivePath();
const brand = computed(() => page.props.site?.brand ?? page.props.name);
const badges = computed(() => page.props.badges);

const groups: { label: string | null; items: Item[] }[] = [
    {
        label: null,
        items: [
            {
                label: 'Today',
                href: admin.dashboard.url(),
                icon: Sun,
                exact: true,
            },
            {
                label: 'Messages',
                href: admin.messages.index.url(),
                icon: MessageSquareText,
                permission: 'manage messages',
                badge: 'messages',
            },
            {
                label: 'Repairs and complaints',
                href: admin.issues.index.url(),
                icon: Wrench,
                permission: 'manage repairs',
                badge: 'issues',
            },
            {
                label: 'Jobs to do',
                href: admin.tasks.index.url(),
                icon: ListTodo,
                badge: 'tasks',
            },
        ],
    },
    {
        label: 'Letting',
        items: [
            {
                label: 'Enquiries',
                href: admin.enquiries.index.url(),
                icon: Inbox,
                permission: 'manage messages',
                badge: 'enquiries',
            },
            {
                label: 'Viewings',
                href: admin.viewings.index.url(),
                icon: CalendarCheck,
                permission: 'manage messages',
            },
            {
                label: 'Calendar',
                href: admin.calendar.url(),
                icon: CalendarDays,
            },
            {
                label: 'Short stays',
                href: admin.bookings.index.url(),
                icon: BedDouble,
                permission: 'manage bookings',
            },
        ],
    },
    {
        label: 'Homes and tenants',
        items: [
            {
                label: 'Homes',
                href: admin.properties.index.url(),
                icon: House,
                permission: 'manage properties',
            },
            {
                label: 'Tenants',
                href: admin.tenants.index.url(),
                icon: Users,
                permission: 'manage tenants',
            },
            {
                label: 'Safety checks',
                href: admin.compliance.index.url(),
                icon: ShieldCheck,
                permission: 'manage properties',
            },
            {
                label: 'Documents',
                href: admin.documents.index.url(),
                icon: FileText,
                permission: 'manage documents',
            },
            {
                label: 'Contacts',
                href: admin.contacts.index.url(),
                icon: Contact,
                permission: 'manage repairs',
            },
        ],
    },
    {
        label: 'Money and numbers',
        items: [
            {
                label: 'Money',
                href: admin.money.index.url(),
                icon: PoundSterling,
                permission: 'view money',
            },
            {
                label: 'Spending',
                href: admin.expenses.index.url(),
                icon: Receipt,
                permission: 'manage money',
            },
            {
                label: 'Analytics',
                href: admin.analytics.index.url(),
                icon: ChartLine,
                permission: 'view analytics',
            },
        ],
    },
];

const footer: Item[] = [
    { label: 'Landlord guide', href: admin.guide.url(), icon: Scale },
    { label: 'Agent guide', href: admin.agentGuide.url(), icon: Store },
    {
        label: 'People',
        href: admin.users.index.url(),
        icon: UserCog,
        permission: 'manage users',
    },
    {
        label: 'Settings',
        href: admin.settings.edit.url(),
        icon: Settings,
        permission: 'manage settings',
    },
];

const visible = computed(() =>
    groups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => can(item.permission)),
        }))
        .filter((group) => group.items.length > 0),
);
const visibleFooter = computed(() =>
    footer.filter((item) => can(item.permission)),
);

function count(item: Item): number {
    return item.badge ? (badges.value?.[item.badge] ?? 0) : 0;
}
</script>

<template>
    <Sidebar collapsible="icon" variant="sidebar">
        <SidebarHeader class="px-3 pt-4 pb-3">
            <Link
                :href="admin.dashboard.url()"
                class="flex items-center gap-3 rounded-lg p-1 text-white group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0"
            >
                <BrandMark
                    class="size-9 shrink-0 text-gold-400 group-data-[collapsible=icon]:size-7"
                />
                <span
                    class="font-display text-[1.35rem] leading-none font-semibold group-data-[collapsible=icon]:hidden"
                    >{{ brand }}</span
                >
            </Link>
        </SidebarHeader>

        <SidebarContent>
            <SidebarGroup v-for="group in visible" :key="group.label ?? 'main'">
                <SidebarGroupLabel
                    v-if="group.label"
                    class="text-[0.8rem] font-medium text-sidebar-foreground/60"
                    >{{ group.label }}</SidebarGroupLabel
                >
                <SidebarGroupContent>
                    <SidebarMenu>
                        <SidebarMenuItem
                            v-for="item in group.items"
                            :key="item.href"
                        >
                            <SidebarMenuButton
                                as-child
                                :is-active="isActive(item.href, item.exact)"
                                :tooltip="item.label"
                                class="h-10 text-[0.95rem] data-[active=true]:bg-sidebar-accent data-[active=true]:font-semibold data-[active=true]:text-white data-[active=true]:shadow-[inset_3px_0_0_var(--color-gold-400)]"
                            >
                                <Link
                                    :href="item.href"
                                    :aria-current="
                                        isActive(item.href, item.exact)
                                            ? 'page'
                                            : undefined
                                    "
                                >
                                    <component :is="item.icon" />
                                    <span>{{ item.label }}</span>
                                </Link>
                            </SidebarMenuButton>
                            <SidebarMenuBadge
                                v-if="count(item) > 0"
                                class="rounded-full bg-gold-400 px-2 font-semibold text-tyrian-950"
                                ><span class="sr-only">New: </span
                                >{{ count(item) }}</SidebarMenuBadge
                            >
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
        </SidebarContent>

        <SidebarFooter class="pb-4">
            <SidebarMenu>
                <SidebarMenuItem v-for="item in visibleFooter" :key="item.href">
                    <SidebarMenuButton
                        as-child
                        :is-active="isActive(item.href)"
                        :tooltip="item.label"
                        class="h-10 text-[0.95rem] data-[active=true]:bg-sidebar-accent data-[active=true]:text-white"
                    >
                        <Link :href="item.href">
                            <component :is="item.icon" />
                            <span>{{ item.label }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarFooter>
        <SidebarRail />
    </Sidebar>
</template>
