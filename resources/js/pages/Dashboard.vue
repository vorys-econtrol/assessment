<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

import Heading from '@/components/Heading.vue';

import { Button } from '@/components/ui/button';
import DailySalesChart from '@/features/metrics/components/DailySalesChart.vue';
import MetricCard from '@/features/metrics/components/MetricCard.vue';
import RangeToggle from '@/features/metrics/components/RangeToggle.vue';

import { useMetricsDashboard } from '@/features/metrics/useMetricsDashboard';
import { takeLastDays, toDailySalesPoints } from '@/features/metrics/utils';
import { computed, ref } from 'vue';

// import PlaceholderPattern from '../components/PlaceholderPattern.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

const {
    loading,
    error,
    monthlySales,
    openDeals,
    activeAccounts,
    dailySales,
    refresh,
} = useMetricsDashboard();

const rangeDays = ref(30);

const dailyPoints = computed(() => {
    if (!dailySales.value) return [];
    const points = toDailySalesPoints(dailySales.value.values);
    return takeLastDays(points, rangeDays.value);
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-4">
            <div class="flex items-start justify-between gap-4">
                <Heading
                    title="Sales Insights"
                    description="Key pipeline and revenue signals from the last period."
                />
                <Button variant="outline" @click="refresh">Refresh</Button>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                <MetricCard
                    :label="monthlySales?.label ?? 'Monthly Sales'"
                    :value="monthlySales?.value"
                    :loading="loading"
                    :error="error"
                    format="currency"
                />
                <MetricCard
                    :label="openDeals?.label ?? 'Open Deals'"
                    :value="openDeals?.value"
                    :loading="loading"
                    :error="error"
                />
                <MetricCard
                    :label="activeAccounts?.label ?? 'Active Accounts'"
                    :value="activeAccounts?.value"
                    :loading="loading"
                    :error="error"
                />
            </div>

            <DailySalesChart
                title="Daily Sales"
                :points="dailyPoints"
                :loading="loading"
                :error="error"
            >
                <template #controls>
                    <RangeToggle v-model="rangeDays" />
                </template>
            </DailySalesChart>
        </div>
    </AppLayout>
</template>
