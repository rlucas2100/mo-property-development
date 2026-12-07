<script setup lang="ts">
import type {
    Chart as ChartInstance,
    ChartConfiguration,
    ChartDataset,
    Plugin,
    TooltipModel,
} from 'chart.js';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { Series, Unit } from '@/lib/chart';
import {
    formatTick,
    formatValue,
    mix,
    readVar,
    reducedMotion,
    slotVar,
} from '@/lib/chart';

const props = withDefaults(
    defineProps<{
        /** Names the chart for screen readers and the table. */
        title: string;
        /** Short labels along the bottom, e.g. "Jan". */
        labels: string[];
        /** Fuller labels for the tooltip and table, e.g. "January 2026". */
        longLabels?: string[];
        series: Series[];
        unit?: Unit;
        type?: 'bar' | 'line';
        stacked?: boolean;
        /** Height of the plot, including the labels along the bottom. */
        height?: number;
        /** A plain-English sentence about what the chart shows. */
        summary?: string | null;
    }>(),
    {
        longLabels: undefined,
        unit: 'count',
        type: 'bar',
        stacked: false,
        height: 260,
        summary: null,
    },
);

const canvas = ref<HTMLCanvasElement | null>(null);
const tip = ref<HTMLDivElement | null>(null);
const spoken = ref('');
const failed = ref(false);
let chart: ChartInstance | null = null;
let themeWatcher: MutationObserver | null = null;
let focusIndex = -1;

const slots = computed(() => props.series.map((s, i) => s.slot ?? i + 1));
const longLabel = (i: number) => props.longLabels?.[i] ?? props.labels[i] ?? '';
const describe = computed(
    () =>
        `${props.title}. ${props.summary ?? ''} Use the table below the chart to read every figure.`,
);

/** The highest point on the axis, so ticks can pick full or short numbers. */
const highest = computed(() => {
    if (props.stacked) {
        return Math.max(
            0,
            ...props.labels.map((_, i) =>
                props.series.reduce(
                    (sum, s) => sum + Math.max(0, s.values[i] ?? 0),
                    0,
                ),
            ),
        );
    }

    return Math.max(0, ...props.series.flatMap((s) => s.values));
});

function colours(): string[] {
    return slots.value.map((slot) => readVar(`--chart-${slot}`, '#6f3e9d'));
}

/** A vertical hairline at the hovered point on line charts: readers aim at a date, not a 2px line. */
const crosshair: Plugin = {
    id: 'crosshair',
    afterDatasetsDraw(c) {
        const active = c.tooltip?.getActiveElements() ?? [];

        if (props.type !== 'line' || active.length === 0) {
            return;
        }

        const x = active[0].element.x;
        const { top, bottom } = c.chartArea;
        c.ctx.save();
        c.ctx.strokeStyle = readVar('--muted-foreground', '#5e4b6b');
        c.ctx.globalAlpha = 0.45;
        c.ctx.lineWidth = 1;
        c.ctx.beginPath();
        c.ctx.moveTo(Math.round(x) + 0.5, top);
        c.ctx.lineTo(Math.round(x) + 0.5, bottom);
        c.ctx.stroke();
        c.ctx.restore();
    },
};

/** Draws the tooltip as HTML: the value first and strong, the series name after it. */
function drawTip({ tooltip }: { tooltip: TooltipModel<'bar' | 'line'> }): void {
    const box = tip.value;

    if (!box) {
        return;
    }

    if (tooltip.opacity === 0 || !tooltip.dataPoints?.length) {
        box.style.opacity = '0';

        return;
    }

    const i = tooltip.dataPoints[0].dataIndex;
    const inks = colours();
    box.replaceChildren();

    const head = document.createElement('p');
    head.className = 'mb-1 text-sm text-muted-foreground';
    head.textContent = longLabel(i);
    box.append(head);

    props.series.forEach((s, d) => {
        const row = document.createElement('p');
        row.className = 'flex items-center gap-2 text-sm';
        const key = document.createElement('span');
        key.className = 'inline-block h-0.5 w-3.5 shrink-0 rounded-full';
        key.style.background = inks[d];
        const value = document.createElement('strong');
        value.className = 'font-semibold text-foreground';
        value.textContent = formatValue(s.values[i] ?? 0, props.unit);
        const name = document.createElement('span');
        name.className = 'text-muted-foreground';
        name.textContent = s.label;
        row.append(key, value, name);
        box.append(row);
    });

    const width = box.parentElement?.clientWidth ?? 0;
    let left = tooltip.caretX + 14;

    if (left + box.offsetWidth > width) {
        left = Math.max(0, tooltip.caretX - box.offsetWidth - 14);
    }

    box.style.left = `${left}px`;
    box.style.top = `${Math.max(0, Math.min(tooltip.caretY - 24, props.height - box.offsetHeight))}px`;
    box.style.opacity = '1';
}

function config(animate: boolean): ChartConfiguration<'bar' | 'line'> {
    const surface = readVar('--card', '#ffffff');
    const ink = readVar('--muted-foreground', '#5e4b6b');
    const grid = readVar('--chart-grid', '#ece6f1');
    const family = getComputedStyle(document.body).fontFamily;
    const inks = colours();
    const last = props.series.length - 1;

    const datasets = props.series.map((s, d): ChartDataset<'bar' | 'line'> => {
        if (props.type === 'line') {
            return {
                type: 'line',
                label: s.label,
                data: s.values,
                borderColor: inks[d],
                backgroundColor: `${inks[d]}1a`,
                fill: props.series.length === 1 ? 'origin' : false,
                borderWidth: 2,
                borderJoinStyle: 'round',
                borderCapStyle: 'round',
                tension: 0,
                pointRadius: 0,
                pointHoverRadius: 5,
                pointHitRadius: 14,
                pointBackgroundColor: inks[d],
                pointBorderColor: surface,
                pointBorderWidth: 2,
                pointHoverBorderWidth: 2,
            };
        }

        const top = !props.stacked || d === last;

        return {
            type: 'bar',
            label: s.label,
            data: s.values,
            backgroundColor: inks[d],
            hoverBackgroundColor: mix(inks[d], surface, 0.22),
            maxBarThickness: 24,
            borderRadius: top
                ? { topLeft: 4, topRight: 4, bottomLeft: 0, bottomRight: 0 }
                : 0,
            borderSkipped: 'start',
            // A 2px gap in the card colour between stacked pieces.
            borderColor: surface,
            borderWidth: props.stacked
                ? { top: d === last ? 0 : 2, bottom: 0, left: 0, right: 0 }
                : 0,
            categoryPercentage: 0.72,
            barPercentage:
                props.series.length > 1 && !props.stacked ? 0.88 : 0.8,
        };
    });

    return {
        type: props.type,
        data: { labels: props.labels, datasets },
        plugins: [crosshair],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: animate && !reducedMotion() ? { duration: 450 } : false,
            interaction: { mode: 'index', intersect: false },
            layout: { padding: { top: 6, right: 4 } },
            font: { family, size: 13 },
            scales: {
                x: {
                    stacked: props.stacked,
                    grid: { display: false },
                    border: { color: grid },
                    ticks: {
                        color: ink,
                        font: { family, size: 12 },
                        maxRotation: 0,
                        autoSkipPadding: 10,
                    },
                },
                y: {
                    stacked: props.stacked,
                    beginAtZero: true,
                    grid: { color: grid, lineWidth: 1, drawTicks: false },
                    border: { display: false },
                    ticks: {
                        color: ink,
                        font: { family, size: 12 },
                        padding: 8,
                        maxTicksLimit: 5,
                        callback: (value) =>
                            formatTick(
                                Number(value),
                                props.unit,
                                highest.value,
                            ),
                    },
                },
            },
            plugins: {
                legend: { display: false },
                tooltip: { enabled: false, external: drawTip },
            },
        },
    } as ChartConfiguration<'bar' | 'line'>;
}

async function render(animate = false): Promise<void> {
    try {
        const {
            Chart,
            BarController,
            BarElement,
            CategoryScale,
            Filler,
            LinearScale,
            LineController,
            LineElement,
            PointElement,
            Tooltip,
        } = await import('chart.js');
        Chart.register(
            BarController,
            BarElement,
            CategoryScale,
            Filler,
            LinearScale,
            LineController,
            LineElement,
            PointElement,
            Tooltip,
        );

        if (!canvas.value) {
            return;
        }

        chart?.destroy();
        chart = new Chart(canvas.value, config(animate));
    } catch {
        failed.value = true;
    }
}

/** Arrow keys move along the chart; the values are read out and shown in the tooltip. */
function show(index: number): void {
    if (!chart || props.labels.length === 0) {
        return;
    }

    focusIndex = Math.min(Math.max(index, 0), props.labels.length - 1);
    const points = props.series.map((_, d) => ({
        datasetIndex: d,
        index: focusIndex,
    }));
    chart.setActiveElements(points);
    chart.tooltip?.setActiveElements(points, { x: 0, y: 0 });
    chart.update('none');
    spoken.value = `${longLabel(focusIndex)}: ${props.series
        .map(
            (s) =>
                `${s.label} ${formatValue(s.values[focusIndex] ?? 0, props.unit)}`,
        )
        .join(', ')}`;
}

function onKey(event: KeyboardEvent): void {
    const step: Record<string, number> = {
        ArrowRight: 1,
        ArrowDown: 1,
        ArrowLeft: -1,
        ArrowUp: -1,
    };

    if (event.key === 'Home') {
        show(0);
    } else if (event.key === 'End') {
        show(props.labels.length - 1);
    } else if (event.key in step) {
        show(focusIndex + step[event.key]);
    } else {
        return;
    }

    event.preventDefault();
}

function onBlur(): void {
    chart?.setActiveElements([]);
    chart?.tooltip?.setActiveElements([], { x: 0, y: 0 });
    chart?.update('none');
    spoken.value = '';
}

onMounted(() => {
    void render(true);
    // Light or dark mode, page colour and font changes repaint the chart in the new colours.
    themeWatcher = new MutationObserver(() => void render());
    themeWatcher.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
});

watch(
    () => [props.labels, props.series, props.type, props.stacked, props.unit],
    () => void render(),
    { deep: true },
);

onBeforeUnmount(() => {
    themeWatcher?.disconnect();
    chart?.destroy();
    chart = null;
});
</script>

<template>
    <figure class="space-y-3">
        <ul
            v-if="series.length > 1"
            class="flex flex-wrap gap-x-5 gap-y-1.5 text-sm text-muted-foreground"
        >
            <li
                v-for="(s, i) in series"
                :key="s.key"
                class="flex items-center gap-2"
            >
                <span
                    v-if="type === 'bar'"
                    class="size-3 shrink-0 rounded-[3px]"
                    :style="{ background: slotVar(slots[i]) }"
                    aria-hidden="true"
                />
                <span
                    v-else
                    class="h-0.5 w-4 shrink-0 rounded-full"
                    :style="{ background: slotVar(slots[i]) }"
                    aria-hidden="true"
                />
                {{ s.label }}
            </li>
        </ul>

        <div class="relative" :style="{ height: `${height}px` }">
            <canvas
                v-show="!failed"
                ref="canvas"
                tabindex="0"
                role="img"
                :aria-label="describe"
                class="rounded-md focus-visible:outline-3 focus-visible:outline-offset-4 focus-visible:outline-ring"
                @keydown="onKey"
                @focus="show(focusIndex < 0 ? labels.length - 1 : focusIndex)"
                @blur="onBlur"
            />
            <div
                ref="tip"
                class="pointer-events-none absolute top-0 left-0 z-10 min-w-36 rounded-lg border border-border bg-card px-3 py-2 opacity-0 shadow-lg transition-opacity duration-100"
                aria-hidden="true"
            />
            <p
                v-if="failed"
                class="flex h-full items-center justify-center text-center text-muted-foreground"
            >
                The chart couldn't be drawn. The figures are in the table below.
            </p>
        </div>
        <p class="sr-only" aria-live="polite">{{ spoken }}</p>

        <figcaption v-if="summary" class="text-muted-foreground">
            {{ summary }}
        </figcaption>

        <details class="group">
            <summary
                class="inline-flex min-h-11 cursor-pointer items-center font-medium text-primary underline underline-offset-4"
            >
                <span class="group-open:hidden"
                    >Show these figures as a table</span
                >
                <span class="hidden group-open:inline">Hide the table</span>
            </summary>
            <div class="mt-2 overflow-x-auto">
                <table class="tabular w-full text-sm">
                    <caption class="sr-only">
                        {{ title }}
                    </caption>
                    <thead>
                        <tr
                            class="border-b border-border text-left text-muted-foreground"
                        >
                            <th scope="col" class="py-2 pr-4 font-medium">
                                <span class="sr-only">Period</span>
                            </th>
                            <th
                                v-for="s in series"
                                :key="s.key"
                                scope="col"
                                class="py-2 pl-4 text-right font-medium"
                            >
                                {{ s.label }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(label, i) in labels"
                            :key="i"
                            class="border-b border-border/60"
                        >
                            <th
                                scope="row"
                                class="py-2 pr-4 text-left font-normal"
                            >
                                {{ longLabels?.[i] ?? label }}
                            </th>
                            <td
                                v-for="s in series"
                                :key="s.key"
                                class="py-2 pl-4 text-right"
                            >
                                {{ formatValue(s.values[i] ?? 0, unit) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
    </figure>
</template>
