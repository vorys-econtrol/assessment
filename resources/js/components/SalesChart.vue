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
} from 'chart.js';
import type { ChartOptions } from 'chart.js';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend);

defineProps<{
    label: string;
    values: Record<string, number>;
    isLoading?: boolean;
}>();

const getChartData = (values: Record<string, number>) => {
    const labels = Object.keys(values).map((date) => {
        const d = new Date(date);
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    });

    const data = Object.values(values);

    return {
        labels,
        datasets: [
            {
                label: 'Daily Sales',
                data,
                borderColor: '#3b82f6',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.3,
                fill: true,
                pointRadius: 3,
                pointBackgroundColor: '#3b82f6',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
            },
        ],
    };
};

const chartOptions: ChartOptions<'line'> = {
    responsive: true,
    maintainAspectRatio: true,
    plugins: {
        legend: {
            display: true,
            labels: {
                usePointStyle: true,
                padding: 15,
                color: '#6b7280',
            },
        },
        title: {
            display: false,
        },
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                color: '#6b7280',
                callback: function (value) {
                    return `$${(value as number).toLocaleString()}`;
                },
            },
            grid: {
                color: 'rgba(0, 0, 0, 0.05)',
            },
        },
        x: {
            ticks: {
                color: '#6b7280',
            },
            grid: {
                display: false,
            },
        },
    },
};
</script>

<template>
    <div class="sales-chart">
        <div class="sales-chart__header">
            <h3 class="sales-chart__title">{{ label }}</h3>
        </div>
        <div class="sales-chart__body">
            <div v-if="!isLoading" class="sales-chart__container">
                <Line :data="getChartData(values)" :options="chartOptions" />
            </div>
            <div v-else class="sales-chart__skeleton"></div>
        </div>
    </div>
</template>
