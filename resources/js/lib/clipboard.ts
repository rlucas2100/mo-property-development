import { toast } from 'vue-sonner';

/** Copy text and say so. Falls back to selecting the text if the browser blocks copying. */
export async function copyText(
    text: string,
    done = 'Copied.',
): Promise<boolean> {
    try {
        await navigator.clipboard.writeText(text);
        toast.success(done);

        return true;
    } catch {
        toast.error(
            "Your browser didn't allow copying. Select the text and copy it instead.",
        );

        return false;
    }
}
