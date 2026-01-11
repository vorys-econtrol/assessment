<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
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
    type ChartOptions,
} from 'chart.js';
import { cn } from '@/lib/utils';
import { Loader2 } from 'lucide-vue-next';

// Register Chart.js components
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
    title: string;
    formatAsCurrency?: boolean;
    startDate?: string;
    endDate?: string;
}

const props = withDefaults(defineProps<Props>(), {
    formatAsCurrency: false,
    startDate: undefined,
    endDate: undefined,
});

interface ChartData {
    labels: string[];
    values: number[];
}

const loading = ref<boolean>(false);
const error = ref<string | null>(null);
const chartData = ref<ChartData | null>(null);

// Get CSS variables for theming
const getChartColors = () => {
    const root = document.documentElement;
    const isDark = root.classList.contains('dark');
    const styles = getComputedStyle(root);
    
    // Parse HSL values from CSS variables
    const getHSL = (varName: string, fallback: string): string => {
        const value = styles.getPropertyValue(varName).trim();
        return value || fallback;
    };
    
    return {
        backgroundColor: getHSL('--color-card', isDark ? 'hsl(0 0% 3.9%)' : 'hsl(0 0% 100%)'),
        borderColor: getHSL('--color-primary', isDark ? 'hsl(0 0% 98%)' : 'hsl(0 0% 9%)'),
        pointBackgroundColor: getHSL('--color-primary', isDark ? 'hsl(0 0% 98%)' : 'hsl(0 0% 9%)'),
        pointBorderColor: getHSL('--color-card', isDark ? 'hsl(0 0% 3.9%)' : 'hsl(0 0% 100%)'),
        gridColor: getHSL('--color-border', isDark ? 'hsl(0 0% 14.9%)' : 'hsl(0 0% 92.8%)'),
        textColor: getHSL('--color-foreground', isDark ? 'hsl(0 0% 98%)' : 'hsl(0 0% 3.9%)'),
        mutedColor: getHSL('--color-muted-foreground', isDark ? 'hsl(0 0% 63.9%)' : 'hsl(0 0% 45.1%)'),
        fillColor: isDark 
            ? 'rgba(148, 163, 184, 0.1)'
            : 'rgba(148, 163, 184, 0.2)',
    };
};

const fetchChartData = async () => {
    loading.value = true;
    error.value = null;

    try {
        // Build URL with query parameters
        const url = new URL(props.endpoint, window.location.origin);
        if (props.startDate) {
            url.searchParams.append('start_date', props.startDate);
        }
        if (props.endDate) {
            url.searchParams.append('end_date', props.endDate);
        }

        const response = await fetch(url.toString(), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error('Failed to fetch chart data');
        }

        const responseData = await response.json();
        
        // API returns: { label: string, values: { [date: string]: number } }
        if (responseData.values && typeof responseData.values === 'object') {
            const dates = Object.keys(responseData.values).sort();
            const values = dates.map(date => responseData.values[date]);
            
            // Format dates for display (MMM DD format)
            const formattedLabels = dates.map(date => {
                const d = new Date(date);
                return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            });

            chartData.value = {
                labels: formattedLabels,
                values: values,
            };
        } else {
            throw new Error('Invalid chart data format');
        }
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'An error occurred';
        console.error(err);
        chartData.value = null;
    } finally {
        loading.value = false;
    }
};

onMounted(async () => {
    await fetchChartData();
});

// Format number for tooltip
const formatValue = (value: number): string => {
    if (props.formatAsCurrency) {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(value);
    }
    return new Intl.NumberFormat('en-US').format(value);
};

// Chart.js data configuration
const chartJsData = computed(() => {
    if (!chartData.value) {
        return {
            labels: [],
            datasets: [],
        };
    }

    const colors = getChartColors();

    return {
        labels: chartData.value.labels,
        datasets: [
            {
                label: props.title,
                data: chartData.value.values,
                borderColor: colors.borderColor,
                backgroundColor: colors.fillColor,
                pointBackgroundColor: colors.pointBackgroundColor,
                pointBorderColor: colors.pointBorderColor,
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
                borderWidth: 2,
                fill: true,
                tension: 0.4, // Smooth curves
            },
        ],
    };
});

// Chart.js options
const chartOptions = computed<ChartOptions<'line'>>(() => {
    const colors = getChartColors();

    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false,
            },
            tooltip: {
                backgroundColor: colors.backgroundColor,
                titleColor: colors.textColor,
                bodyColor: colors.textColor,
                borderColor: colors.borderColor,
                borderWidth: 1,
                padding: 12,
                displayColors: false,
                callbacks: {
                    label: (context) => {
                        const value = context.parsed.y;
                        return formatValue(value);
                    },
                },
            },
        },
        scales: {
            x: {
                grid: {
                    color: colors.gridColor,
                    drawBorder: false,
                },
                ticks: {
                    color: colors.mutedColor,
                    font: {
                        size: 11,
                    },
                },
            },
            y: {
                grid: {
                    color: colors.gridColor,
                    drawBorder: false,
                },
                ticks: {
                    color: colors.mutedColor,
                    font: {
                        size: 11,
                    },
                    callback: (value) => {
                        if (typeof value === 'number') {
                            return props.formatAsCurrency
                                ? new Intl.NumberFormat('en-US', {
                                      style: 'currency',
                                      currency: 'USD',
                                      notation: 'compact',
                                  }).format(value)
                                : new Intl.NumberFormat('en-US', {
                                      notation: 'compact',
                                  }).format(value);
                        }
                        return value;
                    },
                },
            },
        },
    };
});
</script>

<template>
    <div class="relative h-full w-full">
        <div v-if="loading" class="flex h-[400px] items-center justify-center">
            <Loader2 class="h-6 w-6 animate-spin text-muted-foreground" />
        </div>
        <div v-else-if="error" class="flex h-[400px] items-center justify-center">
            <p class="text-sm text-destructive">{{ error }}</p>
        </div>
        <div v-else-if="chartData && chartData.labels.length > 0" class="h-[400px] w-full">
            <Line :data="chartJsData" :options="chartOptions" />
        </div>
        <div v-else class="flex h-[400px] items-center justify-center">
            <p class="text-sm text-muted-foreground">No data available</p>
        </div>
    </div>
</template>
