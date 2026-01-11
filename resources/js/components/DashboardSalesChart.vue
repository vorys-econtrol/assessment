<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { Line, Bar } from 'vue-chartjs';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement,
    Title,
    Tooltip,
    Legend,
    Filler,
    type ChartOptions,
} from 'chart.js';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import { Loader2, Calendar, BarChart3, LineChart, AreaChart, TrendingUp, Layers } from 'lucide-vue-next';

// Register Chart.js components
ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement,
    Title,
    Tooltip,
    Legend,
    Filler
);

type ChartType = 'line' | 'area' | 'bar' | 'spline' | 'step';
type TimeWindow = '7d' | '30d' | '90d' | 'custom';

interface ChartData {
    labels: string[];
    values: number[];
}

// localStorage keys
const STORAGE_KEY_CHART_TYPE = 'dashboard.chartType';
const STORAGE_KEY_TIME_WINDOW = 'dashboard.timeWindow';
const STORAGE_KEY_CUSTOM_DATES = 'dashboard.customDates';

const loading = ref<boolean>(false);
const error = ref<string | null>(null);
const chartData = ref<ChartData | null>(null);

// Chart type state (with localStorage persistence)
const chartType = ref<ChartType>((localStorage.getItem(STORAGE_KEY_CHART_TYPE) as ChartType) || 'line');

// Time window state (with localStorage persistence)
const timeWindow = ref<TimeWindow>((localStorage.getItem(STORAGE_KEY_TIME_WINDOW) as TimeWindow) || '30d');
const customStartDate = ref<string>('');
const customEndDate = ref<string>('');
const showCustomPicker = ref<boolean>(false);

// Load custom dates from localStorage
onMounted(() => {
    const savedCustomDates = localStorage.getItem(STORAGE_KEY_CUSTOM_DATES);
    if (savedCustomDates) {
        try {
            const dates = JSON.parse(savedCustomDates);
            customStartDate.value = dates.startDate || '';
            customEndDate.value = dates.endDate || '';
        } catch (e) {
            // Invalid JSON, ignore
        }
    }
    fetchChartData();
});

// Save chart type to localStorage
watch(chartType, (newType) => {
    localStorage.setItem(STORAGE_KEY_CHART_TYPE, newType);
});

// Save time window to localStorage
watch(timeWindow, (newWindow) => {
    localStorage.setItem(STORAGE_KEY_TIME_WINDOW, newWindow);
    if (newWindow !== 'custom') {
        showCustomPicker.value = false;
        fetchChartData();
    }
});

// Get date range based on time window
const getDateRange = computed(() => {
    const endDate = new Date();
    endDate.setHours(23, 59, 59, 999); // End of today
    
    if (timeWindow.value === 'custom') {
        if (customStartDate.value && customEndDate.value) {
            return {
                startDate: customStartDate.value,
                endDate: customEndDate.value,
            };
        }
        // Fallback to 30 days if custom not set
        const start = new Date();
        start.setDate(start.getDate() - 30);
        return {
            startDate: start.toISOString().split('T')[0],
            endDate: endDate.toISOString().split('T')[0],
        };
    }
    
    const startDate = new Date();
    if (timeWindow.value === '7d') {
        startDate.setDate(startDate.getDate() - 7);
    } else if (timeWindow.value === '30d') {
        startDate.setDate(startDate.getDate() - 30);
    } else if (timeWindow.value === '90d') {
        startDate.setDate(startDate.getDate() - 90);
    }
    
    return {
        startDate: startDate.toISOString().split('T')[0],
        endDate: endDate.toISOString().split('T')[0],
    };
});

// Fetch chart data from API
const fetchChartData = async () => {
    loading.value = true;
    error.value = null;

    try {
        const dateRange = getDateRange.value;
        const url = new URL('/api/metrics/daily-sales', window.location.origin);
        url.searchParams.append('start_date', dateRange.startDate);
        url.searchParams.append('end_date', dateRange.endDate);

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

// Apply custom date range
const applyCustomDateRange = () => {
    if (customStartDate.value && customEndDate.value) {
        // Validate dates
        const start = new Date(customStartDate.value);
        const end = new Date(customEndDate.value);
        
        if (start > end) {
            error.value = 'Start date must be before end date';
            return;
        }
        
        // Save to localStorage
        localStorage.setItem(STORAGE_KEY_CUSTOM_DATES, JSON.stringify({
            startDate: customStartDate.value,
            endDate: customEndDate.value,
        }));
        
        // Set timeWindow to 'custom' to show active state
        timeWindow.value = 'custom';
        showCustomPicker.value = false;
        fetchChartData();
    }
};

// Get CSS variables for theming
const getChartColors = () => {
    const root = document.documentElement;
    const isDark = root.classList.contains('dark');
    const styles = getComputedStyle(root);
    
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

// Format currency for tooltip
const formatCurrency = (value: number): string => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(value);
};

// Calculate point colors for spline chart (green for increase, red for decrease)
const calculatePointColors = (values: number[]): string[] => {
    const colors = [];
    for (let i = 0; i < values.length; i++) {
        if (i === 0) {
            colors.push('#22c55e'); // Green for first point
        } else {
            const prev = values[i - 1];
            const current = values[i];
            // Green for increase, red for decrease
            colors.push(current >= prev ? '#22c55e' : '#ef4444');
        }
    }
    return colors;
};

// Calculate linear regression line (y = mx + b)
// Returns array of y values for the regression line
const calculateLinearRegression = (values: number[]): number[] => {
    const n = values.length;
    if (n < 2) return values;
    
    // x values are indices (0, 1, 2, ...)
    let sumX = 0;
    let sumY = 0;
    let sumXY = 0;
    let sumXX = 0;
    
    for (let i = 0; i < n; i++) {
        sumX += i;
        sumY += values[i];
        sumXY += i * values[i];
        sumXX += i * i;
    }
    
    // Calculate slope (m) and intercept (b)
    const slope = (n * sumXY - sumX * sumY) / (n * sumXX - sumX * sumX);
    const intercept = (sumY - slope * sumX) / n;
    
    // Generate regression line values
    const regressionValues: number[] = [];
    for (let i = 0; i < n; i++) {
        regressionValues.push(slope * i + intercept);
    }
    
    return regressionValues;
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
    const isAreaOrLine = chartType.value === 'area' || chartType.value === 'line' || chartType.value === 'spline' || chartType.value === 'step';
    const isSpline = chartType.value === 'spline';
    
    // For spline chart, use linear regression line with colored dots
    if (isSpline) {
        const pointColors = calculatePointColors(chartData.value.values);
        const regressionLine = calculateLinearRegression(chartData.value.values);
        const GREEN_DARK = '#16a34a';
        const RED_DARK = '#dc2626';
        
        return {
            labels: chartData.value.labels,
            datasets: [
                {
                    label: 'Trend Line',
                    data: regressionLine,
                    borderColor: colors.borderColor,
                    backgroundColor: 'transparent',
                    pointBackgroundColor: 'transparent',
                    pointBorderColor: 'transparent',
                    pointRadius: 0,
                    pointHoverRadius: 0,
                    borderWidth: 2,
                    fill: false,
                    tension: 0, // Straight linear regression line
                    cubicInterpolationMode: undefined,
                    spanGaps: false,
                },
                {
                    label: 'Data Points',
                    data: chartData.value.values,
                    borderColor: 'transparent',
                    backgroundColor: 'transparent',
                    pointBackgroundColor: pointColors,
                    pointBorderColor: pointColors.map(color => color === '#22c55e' ? GREEN_DARK : RED_DARK),
                    pointBorderWidth: 3,
                    pointRadius: 6,
                    pointHoverRadius: 8,
                    borderWidth: 0,
                    fill: false,
                    showLine: false, // Only show points, not connecting lines
                    tension: 0,
                    spanGaps: false,
                },
            ],
        };
    }

    // Standard single dataset for other chart types
    return {
        labels: chartData.value.labels,
        datasets: [
            {
                label: 'Daily Sales',
                data: chartData.value.values,
                borderColor: colors.borderColor,
                backgroundColor: chartType.value === 'area' || chartType.value === 'bar' ? colors.fillColor : 'transparent',
                pointBackgroundColor: isAreaOrLine ? colors.pointBackgroundColor : 'transparent',
                pointBorderColor: isAreaOrLine ? colors.pointBorderColor : 'transparent',
                pointBorderWidth: isAreaOrLine ? 2 : 0,
                pointRadius: isAreaOrLine ? 4 : 0,
                pointHoverRadius: isAreaOrLine ? 6 : 0,
                borderWidth: isAreaOrLine ? 2 : 0,
                fill: chartType.value === 'area',
                tension: chartType.value === 'step' ? 0 : chartType.value === 'line' ? 0 : chartType.value === 'area' ? 0.4 : 0,
                stepped: chartType.value === 'step' ? ('before' as const) : false,
                cubicInterpolationMode: undefined,
                spanGaps: false,
            },
        ],
    };
});

// Chart.js options based on chart type
const chartOptions = computed<ChartOptions<'line' | 'bar'>>(() => {
    const colors = getChartColors();
    const isSpline = chartType.value === 'spline';

    return {
        responsive: true,
        maintainAspectRatio: false,
        interaction: {
            intersect: false,
            mode: 'index' as const,
        },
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
                displayColors: isSpline,
                filter: isSpline ? (tooltipItem) => {
                    // Only show tooltip for data points, not the trend line
                    return tooltipItem.dataset.label === 'Data Points';
                } : undefined,
                callbacks: {
                    label: (context) => {
                        const value = context.parsed.y;
                        if (isSpline && chartData.value && context.dataIndex !== undefined && context.dataIndex > 0 && typeof value === 'number') {
                            const prev = chartData.value.values[context.dataIndex - 1];
                            if (prev !== null && prev !== undefined && typeof prev === 'number') {
                                const current = value;
                                const diff = current - prev;
                                const percent = prev > 0 ? ((diff / prev) * 100).toFixed(1) : '0.0';
                                const trend = diff >= 0 ? '+' : '';
                                return `${formatCurrency(current)} (${trend}${percent}% vs previous)`;
                            }
                        }
                        return formatCurrency(typeof value === 'number' ? value : 0);
                    },
                },
            },
        },
        scales: {
            x: {
                type: 'category',
                grid: {
                    color: colors.gridColor,
                    drawBorder: false,
                },
                ticks: {
                    color: colors.mutedColor,
                    font: {
                        size: 11,
                    },
                    maxRotation: 45,
                    minRotation: 0,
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
                            return new Intl.NumberFormat('en-US', {
                                style: 'currency',
                                currency: 'USD',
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

// Chart type options with icons
const chartTypeOptions: Array<{ value: ChartType; label: string; icon: any }> = [
    { value: 'line', label: 'Line', icon: LineChart },
    { value: 'area', label: 'Area', icon: AreaChart },
    { value: 'bar', label: 'Bar', icon: BarChart3 },
    { value: 'spline', label: 'Spline', icon: TrendingUp },
    { value: 'step', label: 'Step', icon: Layers },
];
</script>

<template>
    <Card class="w-full">
        <CardHeader>
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <CardTitle>Revenue Performance Analytics</CardTitle>
                
                <!-- Controls -->
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Time Window Selector -->
                    <div class="flex items-center gap-2">
                        <Button
                            v-for="window in ['7d', '30d', '90d']"
                            :key="window"
                            variant="outline"
                            size="sm"
                            :class="[
                                timeWindow === window
                                    ? 'bg-white text-black border-black font-semibold dark:bg-white dark:text-black dark:border-black'
                                    : 'bg-transparent hover:bg-accent',
                            ]"
                            @click="timeWindow = window as TimeWindow"
                        >
                            {{ window }}
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            :class="[
                                timeWindow === 'custom'
                                    ? 'bg-white text-black border-black font-semibold dark:bg-white dark:text-black dark:border-black'
                                    : 'bg-transparent hover:bg-accent',
                            ]"
                            @click="timeWindow = 'custom'; showCustomPicker = !showCustomPicker"
                        >
                            <Calendar class="h-4 w-4 mr-1" />
                            Custom
                        </Button>
                    </div>
                    
                    <!-- Chart Type Toggle -->
                    <div class="flex items-center gap-1 border rounded-md p-1">
                        <Button
                            v-for="option in chartTypeOptions"
                            :key="option.value"
                            variant="ghost"
                            size="sm"
                            :class="{
                                'bg-primary text-primary-foreground': chartType === option.value,
                            }"
                            @click="chartType = option.value"
                            :title="option.label"
                        >
                            <component :is="option.icon" class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
            </div>
            
            <!-- Custom Date Picker -->
            <div v-if="showCustomPicker" class="mt-4 rounded-lg border bg-muted/50 p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="flex-1">
                        <DatePicker
                            v-model="customStartDate"
                            label="Start Date"
                            placeholder="Select start date"
                        />
                    </div>
                    <div class="flex-1">
                        <DatePicker
                            v-model="customEndDate"
                            label="End Date"
                            placeholder="Select end date"
                        />
                    </div>
                    <div class="flex gap-2">
                        <Button
                            size="sm"
                            @click="applyCustomDateRange"
                            :disabled="!customStartDate || !customEndDate"
                        >
                            Apply
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            @click="showCustomPicker = false"
                        >
                            Cancel
                        </Button>
                    </div>
                </div>
            </div>
        </CardHeader>
        
        <CardContent>
            <div class="relative h-[500px] w-full">
                <div v-if="loading" class="flex h-full items-center justify-center">
                    <Loader2 class="h-6 w-6 animate-spin text-muted-foreground" />
                </div>
                <div v-else-if="error" class="flex h-full items-center justify-center">
                    <p class="text-sm text-destructive">{{ error }}</p>
                </div>
                <div v-else-if="chartData && chartData.labels.length > 0" class="h-full w-full">
                    <Line
                        v-if="chartType !== 'bar'"
                        :data="chartJsData"
                        :options="chartOptions"
                    />
                    <Bar
                        v-else
                        :data="chartJsData"
                        :options="chartOptions"
                    />
                </div>
                <div v-else class="flex h-full items-center justify-center">
                    <p class="text-sm text-muted-foreground">No data available</p>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
