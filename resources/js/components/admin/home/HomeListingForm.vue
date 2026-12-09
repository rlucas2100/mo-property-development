<script setup lang="ts">
/* What the home's page on the website says. */
import { useForm } from '@inertiajs/vue3';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import FormSelect from '@/components/admin/form/FormSelect.vue';
import FormText from '@/components/admin/form/FormText.vue';
import FormTextarea from '@/components/admin/form/FormTextarea.vue';
import { Button } from '@/components/ui/button';
import { clean } from '@/lib/forms';
import { update } from '@/routes/admin/properties';
import type { HomeDetail, HomeOptions } from '@/types';

const props = defineProps<{ home: HomeDetail; options: HomeOptions }>();

const positions = Array.from({ length: 21 }, (_, n) => ({
    value: n,
    label: String(n),
}));

const h = props.home;
const form = useForm({
    headline: h.headline ?? '',
    summary: h.summary ?? '',
    description: h.description ?? '',
    features: (h.features ?? []).join('\n'),
    house_rules: (h.house_rules ?? []).join('\n'),
    virtual_tour_url: h.virtual_tour_url ?? '',
    video_url: h.video_url ?? '',
    placeholder_art: h.placeholder_art,
    is_featured: h.is_featured,
    slug: h.slug,
    sort_order: h.sort_order,
});

function submit(): void {
    form.transform((data) => clean(data, ['features', 'house_rules'])).put(
        update.url(h.slug),
        { preserveScroll: true },
    );
}
</script>

<template>
    <form class="space-y-5" @submit.prevent="submit">
        <FormText
            v-model="form.headline"
            label="Headline"
            optional
            hint="One line under the name."
            :maxlength="220"
            :error="form.errors.headline"
        />
        <FormTextarea
            v-model="form.summary"
            label="Short summary"
            optional
            hint="Shown on the home cards. Two or three sentences."
            :rows="3"
            :maxlength="1000"
            :error="form.errors.summary"
        />
        <FormTextarea
            v-model="form.description"
            label="Full description"
            optional
            hint="Leave a blank line between paragraphs."
            :rows="8"
            :maxlength="20000"
            :error="form.errors.description"
        />
        <FormTextarea
            v-model="form.features"
            label="Features"
            optional
            hint="One per line, like: Washing machine, Fast wifi, Five minutes to the station."
            :rows="5"
            :error="form.errors.features"
        />
        <FormTextarea
            v-if="home.let_type === 'short_stay' || home.flexible"
            v-model="form.house_rules"
            label="House rules"
            optional
            hint="One per line, like: No parties, Check-in after 3pm."
            :rows="4"
            :error="form.errors.house_rules"
        />
        <div class="grid gap-5 sm:grid-cols-2">
            <FormText
                v-model="form.virtual_tour_url"
                label="Virtual tour link"
                type="url"
                optional
                :error="form.errors.virtual_tour_url"
            />
            <FormText
                v-model="form.video_url"
                label="Video link"
                type="url"
                optional
                :error="form.errors.video_url"
            />
        </div>
        <FormSelect
            v-model="form.placeholder_art"
            label="Drawing to show until there are photos"
            :options="options.placeholderArt"
            :error="form.errors.placeholder_art"
        />
        <FormCheck
            v-model="form.is_featured"
            label="Show it on the front page"
        />
        <details class="rounded-lg border border-border p-4">
            <summary class="cursor-pointer font-medium">
                Web address and order
            </summary>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <FormText
                    v-model="form.slug"
                    label="Web address ending"
                    hint="Letters, numbers and dashes. Changing it breaks old links."
                    :maxlength="120"
                    :error="form.errors.slug"
                />
                <FormSelect
                    v-model="form.sort_order"
                    label="Position in lists"
                    :options="positions"
                    hint="Lower numbers come first."
                    :error="form.errors.sort_order"
                />
            </div>
        </details>
        <Button type="submit" class="min-h-11" :disabled="form.processing"
            >Save website text</Button
        >
    </form>
</template>
