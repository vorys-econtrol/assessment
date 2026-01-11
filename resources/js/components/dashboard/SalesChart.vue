<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
    ChartOptions,
    ChartData
} from 'chart.js';
import { Line } from 'vue-chartjs';
import { format, parseISO, subDays } from 'date-fns';
import { useAppearance } from '@/composables/useAppearance';

ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend
);

const { appearance } = useAppearance();

interface Props {
    data: Record<string, number>; // Date string -> Value
    loading?: boolean;
    error?: boolean;
}

const props = defineProps<Props>();

const timeWindows = [
    { label: '7 Days', value: 7 },
    { label: '30 Days', value: 30 },
    { label: '60 Days', value: 60 },
    { label: '90 Days', value: 90 },
    { label: 'Max', value: 0 }, // 0 means max/custom
];

const selectedWindow = ref(30);

// Colors based on theme
const chartColors = computed(() => {
    const isDark = appearance.value === 'dark' || (appearance.value === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    return {
        borderColor: isDark ? '#60a5fa' : '#3b82f6',
        backgroundColor: isDark ? 'rgba(96, 165, 250, 0.1)' : 'rgba(59, 130, 246, 0.1)',
        gridColor: isDark ? '#374151' : '#e5e7eb',
        textColor: isDark ? '#9ca3af' : '#6b7280'
    };
});

const sortedData = computed(() => {
    if (!props.data) return [];
    return Object.entries(props.data)
        .sort((a, b) => new Date(a[0]).getTime() - new Date(b[0]).getTime());
});

const displayedData = computed(() => {
    const allData = sortedData.value;
    if (selectedWindow.value === 0 || selectedWindow.value >= allData.length) {
        return allData;
    }
    // Slice the last N days
    return allData.slice(-selectedWindow.value);
});

const chartData = computed<ChartData<'line'>>(() => {
    const labels = displayedData.value.map(([date]) => format(parseISO(date), 'MMM d'));
    const values = displayedData.value.map(([, value]) => value);

    return {
        labels,
        datasets: [
            {
                label: 'Sales',
                borderColor: chartColors.value.borderColor,
                backgroundColor: chartColors.value.backgroundColor,
                data: values,
                fill: true,
                tension: 0.4, // Smooth curve
                pointRadius: 3,
                pointHoverRadius: 6
            }
        ]
    };
});

const chartOptions = computed<ChartOptions<'line'>>(() => ({
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false
        },
        tooltip: {
            mode: 'index',
            intersect: false,
            backgroundColor: chartColors.value.gridColor === '#374151' ? '#1f2937' : '#ffffff',
            titleColor: chartColors.value.textColor,
            bodyColor: chartColors.value.textColor,
            borderColor: chartColors.value.gridColor,
            borderWidth: 1,
        }
    },
    scales: {
        x: {
            grid: {
                display: false,
                color: chartColors.value.gridColor
            },
            ticks: {
                color: chartColors.value.textColor,
                maxTicksLimit: 8
            }
        },
        y: {
            grid: {
                color: chartColors.value.gridColor,
            },
            ticks: {
                color: chartColors.value.textColor,
                callback: (value) => `$${value}`
            }
        }
    },
    interaction: {
        intersect: false,
        mode: 'nearest',
    },
}));

</script>

<template>
    <div class="dashboard-card flex flex-col h-full">
        <div class="dashboard-card__header flex-wrap gap-4">
            <h3 class="dashboard-card__title">Sales Over Time</h3>
            
            <!-- Window Selector -->
            <div class="window-selector" role="radiogroup" aria-label="Time window selector">
                <button
                    v-for="window in timeWindows"
                    :key="window.value"
                    :class="['window-selector__btn', { 'is-active': selectedWindow === window.value }]"
                    @click="selectedWindow = window.value"
                    :aria-pressed="selectedWindow === window.value"
                    type="button"
                >
                    {{ window.label }}
                </button>
            </div>
        </div>

        <div class="flex-1 min-h-[300px] w-full relative">
            <div v-if="loading" class="absolute inset-0 flex items-center justify-center bg-white/50 dark:bg-gray-800/50 z-10">
                 <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-500"></div>
            </div>
            
             <div v-else-if="error" class="absolute inset-0 flex items-center justify-center text-red-500">
                Failed to load chart data
            </div>

            <Line 
                v-else
                :data="chartData" 
                :options="chartOptions" 
            />
        </div>
        
        <!-- Screen Reader Text -->
        <div class="sr-only">
             Chart showing sales data for the last {{ selectedWindow === 0 ? 'available period' : selectedWindow + ' days' }}.
             <table v-if="displayedData.length > 0">
                 <caption>Sales Data Table</caption>
                 <thead>
                     <tr>
                         <th scope="col">Date</th>
                         <th scope="col">Sales</th>
                     </tr>
                 </thead>
                 <tbody>
                     <tr v-for="[date, value] in displayedData" :key="date">
                         <td>{{ date }}</td>
                         <td>{{ value }}</td>
                     </tr>
                 </tbody>
             </table>
        </div>
    </div>
</template>
