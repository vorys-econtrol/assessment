<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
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
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

// Register ChartJS components
ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
    Filler
);

interface Props {
    endpoint: string;
}

interface DailySalesData {
    label: string;
    values: Record<string, number>[];
}

const props = defineProps<Props>();

const chartLabel = ref<string>('');
const chartData = ref<Record<string, number>[]>([]);
const loading = ref<boolean>(true);
const error = ref<string | null>(null);

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false,
        },
        tooltip: {
            mode: 'index' as const,
            intersect: false,
        },
    },
    scales: {
        x: {
            grid: {
                display: false,
            },
        },
        y: {
            beginAtZero: true,
            ticks: {
                callback: (value: number | string) => {
                    return typeof value === 'number' ? `$${value.toLocaleString()}` : value;
                },
            },
        },
    },
};

const chartDataset = computed(() => {
    if (chartData.value.length === 0) {
        return {
            labels: [],
            datasets: [],
        };
    }

    const dates = chartData.value.map((item) => Object.keys(item)[0]);
    const values = chartData.value.map((item) => Object.values(item)[0]);

    return {
        labels: dates.map(date => {
            const d = new Date(date);
            return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        }),
        datasets: [
            {
                label: chartLabel.value,
                data: values,
                borderColor: 'rgb(99, 102, 241)',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                fill: true,
                tension: 0.4,
            },
        ],
    };
});

const fetchSalesData = async () => {
    loading.value = true;
    error.value = null;

    try {
        const response = await fetch(props.endpoint);
        if (!response.ok) {
            throw new Error(`Failed to fetch sales data: ${response.statusText}`);
        }

        const data: DailySalesData = await response.json();
        chartLabel.value = data.label;
        chartData.value = data.values;
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'An error occurred';
    } finally {
        loading.value = false;
    }
};

onMounted(() => {
    fetchSalesData();
});
</script>

<template>
    <Card class="h-full">
        <CardHeader>
            <CardTitle class="text-lg font-semibold">
                {{ loading ? 'Loading...' : chartLabel }}
            </CardTitle>
        </CardHeader>
        <CardContent class="h-[calc(100%-5rem)]">
            <div v-if="loading" class="flex h-full items-center justify-center">
                <p class="text-muted-foreground">Loading chart data...</p>
            </div>
            <div v-else-if="error" class="flex h-full items-center justify-center">
                <p class="text-sm text-destructive">{{ error }}</p>
            </div>
            <div v-else class="h-full">
                <Line :data="chartDataset" :options="chartOptions" />
            </div>
        </CardContent>
    </Card>
</template>
