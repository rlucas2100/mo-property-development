<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Bath, BedDouble, MapPin, Users } from '@lucide/vue';
import AvailabilityBadge from '@/components/site/AvailabilityBadge.vue';
import HomeImage from '@/components/site/HomeImage.vue';
import type { PropertyCard } from '@/types';

withDefaults(
    defineProps<{ home: PropertyCard; headingLevel?: 'h2' | 'h3' }>(),
    {
        headingLevel: 'h3',
    },
);
</script>

<template>
    <article
        class="group relative flex flex-col overflow-hidden rounded-2xl border border-border bg-card transition-[border-color,box-shadow] hover:border-tyrian-300 hover:shadow-[0_14px_40px_-18px_rgb(42_14_58/0.35)]"
    >
        <div class="relative aspect-[4/3] overflow-hidden bg-tyrian-900">
            <HomeImage
                :image="home.image"
                :art="home.art"
                sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
            />
            <AvailabilityBadge
                :availability="home.availability"
                on-image
                class="absolute top-3 left-3"
            />
        </div>
        <div class="flex flex-1 flex-col p-5">
            <p
                v-if="home.area || home.locationLabel"
                class="flex items-start gap-1.5 text-sm text-muted-foreground"
            >
                <MapPin
                    class="mt-0.5 size-4 shrink-0 text-gold-600"
                    aria-hidden="true"
                />
                {{ home.locationLabel ?? home.area?.name }}
            </p>
            <component
                :is="headingLevel"
                class="mt-1 font-display text-[1.7rem] leading-tight font-semibold text-tyrian-800 dark:text-white"
            >
                <Link
                    :href="home.url"
                    class="group-has-[:focus-visible]:underline after:absolute after:inset-0 after:content-[''] focus-visible:outline-none"
                    >{{ home.name }}</Link
                >
            </component>
            <p
                v-if="home.headline || home.summary"
                class="mt-2 line-clamp-3 text-[0.95rem] text-muted-foreground"
            >
                {{ home.headline ?? home.summary }}
            </p>
            <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                <li class="font-medium">{{ home.letTypeLabel }}</li>
                <li v-if="home.bedrooms" class="flex items-center gap-1.5">
                    <BedDouble
                        class="size-4 text-tyrian-500"
                        aria-hidden="true"
                    />
                    {{ home.bedrooms }}
                    {{ home.bedrooms === 1 ? 'bedroom' : 'bedrooms' }}
                </li>
                <li v-if="home.bathrooms" class="flex items-center gap-1.5">
                    <Bath class="size-4 text-tyrian-500" aria-hidden="true" />
                    {{ home.bathrooms }}
                    {{ home.bathrooms === 1 ? 'bathroom' : 'bathrooms' }}
                </li>
                <li v-if="home.maxGuests" class="flex items-center gap-1.5">
                    <Users class="size-4 text-tyrian-500" aria-hidden="true" />
                    Sleeps {{ home.maxGuests }}
                </li>
            </ul>
            <div v-if="home.price" class="mt-auto border-t border-border pt-4">
                <p class="flex flex-wrap items-baseline gap-x-1.5">
                    <span
                        class="text-lg font-semibold text-tyrian-800 dark:text-white"
                        >{{ home.price.label }}</span
                    >
                    <span class="text-sm text-muted-foreground"
                        >{{ home.price.per
                        }}<template v-if="home.billsIncluded"
                            >, bills included</template
                        ><template v-else-if="home.letType !== 'short_stay'"
                            >, plus bills</template
                        ></span
                    >
                </p>
                <p
                    v-if="home.nightly && home.shortStays"
                    class="mt-1 text-sm text-muted-foreground"
                >
                    Short stays from
                    <span
                        class="font-semibold text-tyrian-800 dark:text-white"
                        >{{ home.nightly.label }}</span
                    >
                    a night
                </p>
            </div>
        </div>
    </article>
</template>
