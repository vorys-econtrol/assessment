<script setup lang="ts">
import { Line } from 'vue-chartjs';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import Skeleton from '@/components/ui/skeleton/Skeleton.vue';
import { useDailySales } from '@/composables/useMetrics';
import { onMounted, computed } from 'vue';

ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
    Filler,
);

const { data, loading, error, refresh } = useDailySales();

onMounted(() => refresh());

/** Sorted [date, value] pairs for charting. */
const chartData = computed(() => {
    const raw = data.value?.values;
    if (!raw || typeof raw !== 'object') return [];
    return Object.entries(raw)
        .sort(([a], [b]) => a.localeCompare(b))
        .map(([date, value]) => [date, value] as const);
});

const chartLabel = computed(() => data.value?.label ?? 'Daily Sales');

function getChartColor(): { border: string; fill: string } {
    if (typeof document === 'undefined') {
        return { border: 'hsl(220 70% 50%)', fill: 'hsl(220 70% 50% / 0.2)' };
    }
    const color = getComputedStyle(document.documentElement)
        .getPropertyValue('--chart-1')
        .trim();
    const border = color || 'hsl(220 70% 50%)';
    const fill = border.includes('/') ? border : `${border.replace(')', ' / 0.2)')}`;
    return { border, fill };
}

const chartConfig = computed(() => {
    const { border, fill } = getChartColor();
    return {
        labels: chartData.value.map(([date]) => {
            const d = new Date(date);
            return d.toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric',
            });
        }),
        datasets: [
            {
                label: 'Sales',
                data: chartData.value.map(([, value]) => value),
                fill: true,
                borderColor: border,
                backgroundColor: fill,
                tension: 0.3,
            },
        ],
    };
});

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
    },
    scales: {
        x: {
            grid: { display: false },
            ticks: {
                maxTicksLimit: 8,
            },
        },
        y: {
            beginAtZero: true,
        },
    },
};
</script>

<template>
    <Card class="overflow-hidden">
        <CardHeader class="pb-2">
            <CardTitle class="text-sm font-medium text-muted-foreground">
                <template v-if="loading">
                    <Skeleton class="h-4 w-48" />
                </template>
                <template v-else-if="error">
                    <span class="text-destructive">Error loading chart data</span>
                </template>
                <template v-else>
                    {{ chartLabel }}
                </template>
            </CardTitle>
        </CardHeader>
        <CardContent>
            <div class="min-h-[220px] w-full">
                <template v-if="loading">
                    <Skeleton class="h-[220px] w-full" />
                </template>
                <template v-else-if="error || chartData.length === 0">
                    <div
                        class="flex h-[220px] items-center justify-center rounded-lg border border-dashed text-muted-foreground"
                    >
                        No data to display
                    </div>
                </template>
                <template v-else>
                    <div class="h-[220px] w-full">
                        <Line :data="chartConfig" :options="chartOptions" />
                    </div>
                </template>
            </div>
        </CardContent>
    </Card>
</template>
