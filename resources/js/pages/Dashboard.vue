<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import MetricCard from '@/components/MetricCard.vue';
import SalesChart from '@/components/SalesChart.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
        >
            <div class="grid auto-rows-min gap-4 md:grid-cols-3">
                <MetricCard endpoint="/api/metrics/monthly-sales" />
                <MetricCard endpoint="/api/metrics/open-deals" />
                <MetricCard endpoint="/api/metrics/active-accounts" />
            </div>
            <div
                class="relative min-h-[100vh] flex-1 rounded-xl md:min-h-min"
            >
                <SalesChart endpoint="/api/metrics/daily-sales" />
            </div>
        </div>
    </AppLayout>
</template>
