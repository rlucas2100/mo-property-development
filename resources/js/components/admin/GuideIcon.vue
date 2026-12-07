<script setup lang="ts">
/* The guide's topics name their icon; this turns the name into the drawing. */
import {
    BedDouble,
    BookOpen,
    CalendarDays,
    Database,
    DoorOpen,
    Handshake,
    IdCard,
    KeyRound,
    Leaf,
    PawPrint,
    PiggyBank,
    ReceiptPoundSterling,
    Scale,
    ShieldCheck,
    TrendingUp,
    Wrench,
} from '@lucide/vue';
import type { Component } from 'vue';

defineProps<{ name: string }>();

const icons: Record<string, Component> = {
    'bed-double': BedDouble,
    'calendar-days': CalendarDays,
    database: Database,
    'door-open': DoorOpen,
    handshake: Handshake,
    'id-card': IdCard,
    'key-round': KeyRound,
    leaf: Leaf,
    'paw-print': PawPrint,
    'piggy-bank': PiggyBank,
    'receipt-pound-sterling': ReceiptPoundSterling,
    scale: Scale,
    'shield-check': ShieldCheck,
    'trending-up': TrendingUp,
    wrench: Wrench,
};
</script>

<template>
    <component :is="icons[name] ?? BookOpen" aria-hidden="true" />
</template>
