<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { formatCentiseconds } from '@/utils/chrono';
import { formatDate } from '@/utils/dates';

// Evolución de los tiempos de una prueba. Eje vertical natural: más abajo, más rápido.
const props = defineProps({
    records: { type: Array, required: true }, // del más antiguo al más reciente
    title: { type: String, required: true },
});

const HEIGHT = 228;
const MARGIN = { top: 14, right: 28, bottom: 46, left: 52 };
const STEPS = [10, 20, 50, 100, 200, 500, 1000, 1500, 3000, 6000, 12000, 30000, 60000];

const box = ref(null);
const width = ref(480);
const active = ref(null);
let observer = null;

onMounted(() => {
    observer = new ResizeObserver(([entry]) => { width.value = Math.max(240, entry.contentRect.width); });
    observer.observe(box.value);
});
onBeforeUnmount(() => observer?.disconnect());

const dayNumber = (dateKey) => Date.parse(`${dateKey}T00:00:00Z`) / 86400000;

const ticks = computed(() => {
    const values = props.records.map((record) => record.time_centiseconds);
    const min = Math.min(...values);
    const max = Math.max(...values);
    const step = STEPS.find((candidate) => (max - min) / candidate <= 4) ?? 60000;
    const list = [];
    const last = Math.max(Math.ceil(max / step) * step, Math.floor(min / step) * step + step);
    for (let tick = Math.floor(min / step) * step; tick <= last; tick += step) list.push(tick);
    return list;
});

const points = computed(() => {
    const days = props.records.map((record) => dayNumber(record.recorded_at));
    const first = days[0];
    const span = days[days.length - 1] - first;
    const plotWidth = width.value - MARGIN.left - MARGIN.right;
    const low = ticks.value[0];
    const high = ticks.value[ticks.value.length - 1];

    return props.records.map((record, index) => ({
        ...record,
        x: MARGIN.left + plotWidth * (span ? (days[index] - first) / span : 0.5),
        y: yFor(record.time_centiseconds, low, high),
    }));
});

function yFor(value, low = ticks.value[0], high = ticks.value[ticks.value.length - 1]) {
    return HEIGHT - MARGIN.bottom - ((value - low) / (high - low)) * (HEIGHT - MARGIN.top - MARGIN.bottom);
}

const best = computed(() => points.value.reduce((a, b) => (b.time_centiseconds < a.time_centiseconds ? b : a)));
const path = computed(() => points.value.map((point, index) => `${index ? 'L' : 'M'}${point.x},${point.y}`).join(''));
const singleDay = computed(() => props.records[0].recorded_at === props.records[props.records.length - 1].recorded_at);

function anchorFor(x) {
    if (x < MARGIN.left + 40) return 'start';
    return x > width.value - 60 ? 'end' : 'middle';
}

const tooltipStyle = computed(() => active.value && {
    left: `${Math.min(Math.max(active.value.x, 60), width.value - 60)}px`,
    top: `${active.value.y > 80 ? active.value.y - 12 : active.value.y + 12}px`,
    transform: `translate(-50%, ${active.value.y > 80 ? '-100%' : '0'})`,
});

function onPointer(event) {
    const x = event.clientX - box.value.getBoundingClientRect().left;
    active.value = points.value.reduce((a, b) => (Math.abs(b.x - x) < Math.abs(a.x - x) ? b : a));
}

function onKey(event) {
    const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
    if (!step) return;
    event.preventDefault();
    const index = active.value ? points.value.findIndex((point) => point.id === active.value.id) + step : points.value.length - 1;
    active.value = points.value[Math.min(Math.max(index, 0), points.value.length - 1)];
}
</script>

<template>
    <div ref="box" class="marks-chart relative">
        <svg
            :width="width"
            :height="HEIGHT"
            role="img"
            tabindex="0"
            :aria-label="`Evolución de los tiempos en ${title}. Mejor marca: ${best.time}, el ${formatDate(best.recorded_at)}.`"
            class="block touch-pan-y rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-400"
            @pointermove="onPointer"
            @pointerdown="onPointer"
            @pointerleave="active = null"
            @blur="active = null"
            @keydown="onKey"
        >
            <g v-for="tick in ticks" :key="tick">
                <line :x1="MARGIN.left" :x2="width - MARGIN.right" :y1="yFor(tick)" :y2="yFor(tick)" class="grid-line" />
                <text :x="MARGIN.left - 8" :y="yFor(tick)" dy="0.32em" text-anchor="end" class="axis-text">{{ formatCentiseconds(tick) }}</text>
            </g>

            <text :x="singleDay ? points[0].x : MARGIN.left" :y="HEIGHT - 6" :text-anchor="singleDay ? 'middle' : 'start'" class="axis-text">{{ formatDate(records[0].recorded_at) }}</text>
            <text v-if="!singleDay" :x="width - MARGIN.right" :y="HEIGHT - 6" text-anchor="end" class="axis-text">{{ formatDate(records[records.length - 1].recorded_at) }}</text>

            <line v-if="active" :x1="active.x" :x2="active.x" :y1="MARGIN.top" :y2="HEIGHT - MARGIN.bottom" class="crosshair" />
            <path :d="path" class="series-line" />
            <circle v-for="point in points" :key="point.id" :cx="point.x" :cy="point.y" :r="point.id === active?.id ? 6 : 4" class="series-dot" />
            <text :x="best.x" :y="best.y + 20" :text-anchor="anchorFor(best.x)" class="best-text">Mejor: {{ formatCentiseconds(best.time_centiseconds) }}</text>
        </svg>

        <div
            v-if="active"
            class="pointer-events-none absolute z-10 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-2 text-center shadow-lg dark:border-zinc-700 dark:bg-zinc-900"
            :style="tooltipStyle"
        >
            <p class="text-sm font-semibold text-gray-900 dark:text-zinc-100">{{ active.time }}</p>
            <p class="text-xs text-gray-500 dark:text-zinc-400">{{ formatDate(active.recorded_at) }}</p>
        </div>
    </div>
</template>

<style scoped>
.marks-chart {
    --surface: #ffffff;
    --series: #257de0;
    --grid: #e5e7eb;
    --axis: #6b7280;
    --ink: #111827;
}
:global(.dark .marks-chart) {
    --surface: #09090b;
    --series: #338ced;
    --grid: #27272a;
    --axis: #a1a1aa;
    --ink: #f4f4f5;
}
.grid-line { stroke: var(--grid); stroke-width: 1; }
.crosshair { stroke: var(--axis); stroke-width: 1; }
.series-line { fill: none; stroke: var(--series); stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; }
.series-dot { fill: var(--series); stroke: var(--surface); stroke-width: 2; }
.axis-text { fill: var(--axis); font-size: 11px; font-variant-numeric: tabular-nums; }
.best-text { fill: var(--ink); font-size: 12px; font-weight: 600; paint-order: stroke; stroke: var(--surface); stroke-width: 4px; }
</style>
