import { computed, onBeforeUnmount, ref } from 'vue';
import { useReading } from '@/composables/useReading';

/*
| Read any text aloud with the browser's own voices (nothing leaves the
| device). Uses the voice and speed from the reading settings, or the best
| British English voice the device has.
*/

const speakingId = ref<string | null>(null);

function bestVoice(name: string | null): SpeechSynthesisVoice | undefined {
    const voices = window.speechSynthesis.getVoices();

    if (name) {
        const chosen = voices.find((voice) => voice.name === name);

        if (chosen) {
            return chosen;
        }
    }

    const british = voices.filter((voice) => voice.lang === 'en-GB');

    return (
        british.find((voice) =>
            /natural|online|enhanced|premium/i.test(voice.name),
        ) ??
        british[0] ??
        voices.find((voice) => voice.lang.startsWith('en'))
    );
}

export function useReadAloud() {
    const supported =
        typeof window !== 'undefined' && 'speechSynthesis' in window;
    const { settings } = useReading();
    const id = Math.random().toString(36).slice(2);

    function stop(): void {
        if (supported) {
            window.speechSynthesis.cancel();
        }

        speakingId.value = null;
    }

    function speak(text: string): void {
        if (!supported || !text.trim()) {
            return;
        }

        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);
        const voice = bestVoice(settings.value.voice);

        if (voice) {
            utterance.voice = voice;
            utterance.lang = voice.lang;
        } else {
            utterance.lang = 'en-GB';
        }

        utterance.rate = settings.value.rate || 1;
        utterance.onend = () => {
            if (speakingId.value === id) {
                speakingId.value = null;
            }
        };
        utterance.onerror = utterance.onend;
        speakingId.value = id;
        window.speechSynthesis.speak(utterance);
    }

    function toggle(text: string): void {
        if (speakingId.value === id) {
            stop();
        } else {
            speak(text);
        }
    }

    onBeforeUnmount(() => {
        if (speakingId.value === id) {
            stop();
        }
    });

    return {
        supported,
        speaking: computed(() => speakingId.value === id),
        speak,
        stop,
        toggle,
    };
}
