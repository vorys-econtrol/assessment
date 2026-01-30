<script setup lang="ts">
import { Card, CardContent } from '@/components/ui/card';
import { Chart, registerables, type ChartConfiguration } from 'chart.js';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import type { DailySalesPoint } from '../types';

Chart.register(...registerables);

const props = withDefaults(
    defineProps<{
        title: string;
        points: DailySalesPoint[];
        loading?: boolean;
        error?: string | null;
    }>(),
    { loading: false, error: null },
);

const canvasRef = ref<HTMLCanvasElement | null>(null);
let chart: Chart | null = null;

const labels = computed(() => props.points.map((p) => p.date));
const values = computed(() => props.points.map((p) => p.value));

function chartColor(varName: string) {
    return getComputedStyle(document.documentElement)
        .getPropertyValue(varName)
        .trim();
}

function destroyChart() {
    chart?.destroy();
    chart = null;
}

function render() {
    if (!canvasRef.value) return;

    const config: ChartConfiguration<'line'> = {
        type: 'line',
        data: {
            labels: labels.value,
            datasets: [
                {
                    label: 'Sales',
                    data: values.value,
                    borderColor: chartColor('--chart-2'),
                    backgroundColor: chartColor('--chart-2'),
                    tension: 0.35,
                    pointRadius: 0,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: { ticks: { callback: (v) => `$${v}` } },
            },
        },
    };

    destroyChart();
    chart = new Chart(canvasRef.value, config);
}

async function safeRender() {
    // Only render when not loading, no error, and DOM is updated
    if (props.loading || props.error) return;
    await nextTick();
    render();
}

onMounted(() => void safeRender());

// When data changes (range toggle OR refresh), re-render
watch(
    () => props.points,
    () => void safeRender(),
    { deep: true },
);

// When loading/error flips, destroy or render accordingly
watch(
    () => props.loading,
    (isLoading) => {
        if (isLoading) destroyChart();
        else void safeRender();
    },
);

watch(
    () => props.error,
    (err) => {
        if (err) destroyChart();
        else void safeRender();
    },
);

onBeforeUnmount(destroyChart);
</script>

<template>
    <Card>
        <CardContent>
            <div class="relative h-64">
                <!-- Always mounted -->
                <canvas ref="canvasRef" class="h-full w-full" />

                <!-- Loading overlay -->
                <div
                    v-if="loading"
                    class="absolute inset-0 animate-pulse rounded-md bg-primary/10"
                />

                <!-- Error overlay -->
                <div
                    v-else-if="error"
                    class="absolute inset-0 flex items-center justify-center text-sm text-destructive"
                >
                    Failed to load
                </div>
            </div>
        </CardContent>
    </Card>
</template>
