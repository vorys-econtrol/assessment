<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import MetricCard from '@/components/dashboard/MetricCard.vue';
import SalesChart from '@/components/dashboard/SalesChart.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

function formatCurrency(value: number): string {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(value);
}
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            class="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4"
        >
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <MetricCard
                    endpoint="monthly-sales"
                    :format-value="formatCurrency"
                />
                <MetricCard endpoint="open-deals" />
                <MetricCard endpoint="active-accounts" />
            </div>
            <div class="flex-1">
                <SalesChart />
            </div>
        </div>
    </AppLayout>
</template>
