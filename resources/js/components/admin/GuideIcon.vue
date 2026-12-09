<script setup lang="ts">
/* The guides' topics name their icon; this turns the name into the drawing. */
import {
    BedDouble,
    BookOpen,
    BuildingComplex,
    CalendarDays,
    ChartColumn,
    ClipboardList,
    Database,
    DoorOpen,
    FilePenLine,
    GraduationCap,
    Handshake,
    IdCard,
    KeyRound,
    Leaf,
    ListChecks,
    Megaphone,
    MessagesSquare,
    PawPrint,
    PiggyBank,
    ReceiptPoundSterling,
    Scale,
    ShieldCheck,
    ShieldExclamationPoint,
    Signpost,
    Store,
    TrendingUp,
    Vault,
    Wrench,
} from '@lucide/vue';
import type { Component } from 'vue';

defineProps<{ name: string }>();

const icons: Record<string, Component> = {
    'bed-double': BedDouble,
    'building-complex': BuildingComplex,
    'calendar-days': CalendarDays,
    'chart-column': ChartColumn,
    'clipboard-list': ClipboardList,
    database: Database,
    'door-open': DoorOpen,
    'file-pen-line': FilePenLine,
    'graduation-cap': GraduationCap,
    handshake: Handshake,
    'id-card': IdCard,
    'key-round': KeyRound,
    leaf: Leaf,
    'list-checks': ListChecks,
    megaphone: Megaphone,
    'messages-square': MessagesSquare,
    'paw-print': PawPrint,
    'piggy-bank': PiggyBank,
    'receipt-pound-sterling': ReceiptPoundSterling,
    scale: Scale,
    'shield-check': ShieldCheck,
    'shield-exclamation-point': ShieldExclamationPoint,
    signpost: Signpost,
    store: Store,
    'trending-up': TrendingUp,
    vault: Vault,
    wrench: Wrench,
};
</script>

<template>
    <component :is="icons[name] ?? BookOpen" aria-hidden="true" />
</template>
