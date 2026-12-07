<script setup lang="ts">
import { BookOpenText, RotateCcw, Volume2 } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';
import ChoiceGroup from '@/components/ChoiceGroup.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useAppearance } from '@/composables/useAppearance';
import { useReadAloud } from '@/composables/useReadAloud';
import { READING_DEFAULTS, useReading } from '@/composables/useReading';
import type { Appearance, ReadingSettings } from '@/types';

withDefaults(defineProps<{ inverse?: boolean; compact?: boolean }>(), {
    inverse: false,
    compact: false,
});

const { settings, update, signedIn } = useReading();
const { appearance, updateAppearance } = useAppearance();
const { supported: canSpeak, speak } = useReadAloud();
const voices = ref<SpeechSynthesisVoice[]>([]);

function loadVoices(): void {
    voices.value = window.speechSynthesis
        .getVoices()
        .filter((voice) => voice.lang.startsWith('en'))
        .sort(
            (a, b) =>
                Number(b.lang === 'en-GB') - Number(a.lang === 'en-GB') ||
                a.name.localeCompare(b.name),
        );
}

onMounted(() => {
    if (canSpeak) {
        loadVoices();
        window.speechSynthesis.addEventListener('voiceschanged', loadVoices);
    }
});

function bind<K extends keyof ReadingSettings>(key: K) {
    return computed<ReadingSettings[K]>({
        get: () => settings.value[key],
        set: (value) => update({ [key]: value } as Partial<ReadingSettings>),
    });
}

const size = bind('size');
const font = bind('font');
const spacing = bind('spacing');
const tint = bind('tint');
const motion = bind('motion');
const summaries = bind('summaries_first');
const voice = bind('voice');
const rate = bind('rate');
const colours = computed<Appearance>({
    get: () => appearance.value,
    set: (value) => updateAppearance(value),
});

function reset(): void {
    update({ ...READING_DEFAULTS });
}
</script>

<template>
    <Sheet>
        <SheetTrigger as-child>
            <Button
                variant="ghost"
                :size="compact ? 'icon' : 'default'"
                class="min-h-11 gap-2"
                :class="
                    inverse
                        ? 'text-white hover:bg-white/10 hover:text-white'
                        : 'text-foreground'
                "
                :aria-label="compact ? 'Reading settings' : undefined"
            >
                <span
                    aria-hidden="true"
                    class="font-display text-xl leading-none font-semibold"
                    >Aa</span
                >
                <span v-if="!compact" class="hidden lg:inline">Reading</span>
            </Button>
        </SheetTrigger>
        <SheetContent class="w-full overflow-y-auto sm:max-w-md">
            <SheetHeader class="border-b border-border pb-4">
                <SheetTitle class="flex items-center gap-2 text-lg">
                    <BookOpenText class="size-5 text-tyrian-600" />
                    Reading settings
                </SheetTitle>
                <SheetDescription>
                    Make the words easier to read. Changes happen straight away
                    and are
                    {{
                        signedIn
                            ? 'saved to your account.'
                            : 'kept in this browser only.'
                    }}
                </SheetDescription>
            </SheetHeader>

            <div class="space-y-7 px-4 pb-8">
                <ChoiceGroup
                    v-model="size"
                    legend="Text size"
                    :columns="4"
                    :options="[
                        {
                            value: 'normal',
                            label: 'A',
                            style: { fontSize: '1rem' },
                        },
                        {
                            value: 'large',
                            label: 'A',
                            style: { fontSize: '1.2rem' },
                        },
                        {
                            value: 'larger',
                            label: 'A',
                            style: { fontSize: '1.4rem' },
                        },
                        {
                            value: 'largest',
                            label: 'A',
                            style: { fontSize: '1.6rem' },
                        },
                    ]"
                />
                <ChoiceGroup
                    v-model="font"
                    legend="Font"
                    :columns="3"
                    :options="[
                        {
                            value: 'lexend',
                            label: 'Lexend',
                            hint: 'Made for easier reading',
                            style: {
                                fontFamily: 'Lexend Variable, sans-serif',
                            },
                        },
                        {
                            value: 'atkinson',
                            label: 'Atkinson',
                            hint: 'Clear letter shapes',
                            style: {
                                fontFamily: 'Atkinson Hyperlegible, sans-serif',
                            },
                        },
                        {
                            value: 'system',
                            label: 'Device',
                            hint: 'Your usual font',
                            style: { fontFamily: 'system-ui, sans-serif' },
                        },
                    ]"
                />
                <ChoiceGroup
                    v-model="spacing"
                    legend="Spacing"
                    :options="[
                        { value: 'normal', label: 'Normal' },
                        {
                            value: 'wide',
                            label: 'Wider',
                            hint: 'More space between letters and lines',
                        },
                    ]"
                />
                <ChoiceGroup
                    v-model="tint"
                    legend="Page colour"
                    :options="[
                        { value: false, label: 'Pearl white' },
                        {
                            value: true,
                            label: 'Soft cream',
                            hint: 'Less glare, can help with dyslexia',
                        },
                    ]"
                />
                <ChoiceGroup
                    v-model="colours"
                    legend="Light or dark"
                    :columns="3"
                    :options="[
                        { value: 'light', label: 'Light' },
                        { value: 'dark', label: 'Dark' },
                        { value: 'system', label: 'Like my device' },
                    ]"
                />
                <ChoiceGroup
                    v-model="motion"
                    legend="Movement"
                    :options="[
                        { value: 'auto', label: 'Normal' },
                        { value: 'reduce', label: 'Less movement' },
                    ]"
                />
                <ChoiceGroup
                    v-if="signedIn"
                    v-model="summaries"
                    legend="Long messages"
                    :options="[
                        {
                            value: true,
                            label: 'Summary first',
                            hint: 'Short version on top, full message below',
                        },
                        {
                            value: false,
                            label: 'Full message',
                            hint: 'Show the whole message first',
                        },
                    ]"
                />

                <fieldset v-if="canSpeak" class="space-y-3">
                    <legend class="text-sm font-semibold">Read aloud</legend>
                    <p class="-mt-1 text-sm text-muted-foreground">
                        Look for the speaker buttons next to longer text.
                    </p>
                    <label class="block space-y-1">
                        <span class="text-sm">Voice</span>
                        <select
                            v-model="voice"
                            class="block min-h-11 w-full rounded-lg border border-input bg-card px-3"
                        >
                            <option :value="null">Best British voice</option>
                            <option
                                v-for="option in voices"
                                :key="option.name"
                                :value="option.name"
                            >
                                {{ option.name }}
                            </option>
                        </select>
                    </label>
                    <label class="block space-y-1">
                        <span class="flex justify-between text-sm"
                            ><span>Speed</span
                            ><span class="tabular">{{
                                rate === 1 ? 'Normal' : `${rate}×`
                            }}</span></span
                        >
                        <input
                            v-model.number="rate"
                            type="range"
                            min="0.6"
                            max="1.6"
                            step="0.1"
                            class="w-full accent-tyrian-600"
                        />
                    </label>
                    <Button
                        variant="outline"
                        class="min-h-11"
                        @click="
                            speak(
                                'Hello. This is how the read aloud voice sounds.',
                            )
                        "
                    >
                        <Volume2 /> Try the voice
                    </Button>
                </fieldset>

                <Button variant="ghost" class="min-h-11" @click="reset">
                    <RotateCcw /> Put everything back
                </Button>
            </div>
        </SheetContent>
    </Sheet>
</template>
