<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import { 
    fetchMonthlySales, 
    fetchOpenDeals, 
    fetchActiveAccounts, 
    fetchDailySales,
    type Metric,
    type DailySalesData
} from '@/api/metrics';
import MetricCard from '@/components/dashboard/MetricCard.vue';
import SalesChart from '@/components/dashboard/SalesChart.vue';
import ThemeToggle from '@/components/dashboard/ThemeToggle.vue';
import { DollarSign, Briefcase, Users } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

// State
const metrics = ref<{
    monthlySales: Metric | null;
    openDeals: Metric | null;
    activeAccounts: Metric | null;
}>({
    monthlySales: null,
    openDeals: null,
    activeAccounts: null
});

const salesData = ref<DailySalesData | null>(null);

const loading = ref({
    monthlySales: true,
    openDeals: true,
    activeAccounts: true,
    salesChart: true
});

const errors = ref({
    monthlySales: false,
    openDeals: false,
    activeAccounts: false,
    salesChart: false
});

// Fetch Data
const loadMetrics = async () => {
    // Monthly Sales
    fetchMonthlySales()
        .then(data => {
            metrics.value.monthlySales = data;
        })
        .catch(() => {
            errors.value.monthlySales = true;
        })
        .finally(() => {
            loading.value.monthlySales = false;
        });

    // Open Deals
    fetchOpenDeals()
        .then(data => {
            metrics.value.openDeals = data;
        })
        .catch(() => {
            errors.value.openDeals = true;
        })
        .finally(() => {
            loading.value.openDeals = false;
        });

    // Active Accounts
    fetchActiveAccounts()
        .then(data => {
            metrics.value.activeAccounts = data;
        })
        .catch(() => {
            errors.value.activeAccounts = true;
        })
        .finally(() => {
            loading.value.activeAccounts = false;
        });

    // Daily Sales Chart
    fetchDailySales()
        .then(data => {
            salesData.value = data;
        })
        .catch(() => {
            errors.value.salesChart = true;
        })
        .finally(() => {
            loading.value.salesChart = false;
        });
};

onMounted(() => {
    loadMetrics();
});

const formatCurrency = (value: number | string | undefined) => {
    if (value === undefined) return '';
    return typeof value === 'number' 
        ? new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(value)
        : value;
};
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            
            <!-- Header Actions -->
            <div class="flex justify-end">
                <ThemeToggle />
            </div>

            <!-- Metrics Grid -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <MetricCard 
                    :label="metrics.monthlySales?.label || 'Monthly Sales'"
                    :value="formatCurrency(metrics.monthlySales?.value)"
                    :loading="loading.monthlySales"
                    :error="errors.monthlySales"
                >
                    <template #icon>
                        <DollarSign class="h-5 w-5 text-green-500" />
                    </template>
                </MetricCard>

                <MetricCard 
                    :label="metrics.openDeals?.label || 'Open Deals'"
                    :value="metrics.openDeals?.value"
                    :loading="loading.openDeals"
                    :error="errors.openDeals"
                >
                    <template #icon>
                        <Briefcase class="h-5 w-5 text-blue-500" />
                    </template>
                </MetricCard>

                <MetricCard 
                    :label="metrics.activeAccounts?.label || 'Active Accounts'"
                    :value="metrics.activeAccounts?.value"
                    :loading="loading.activeAccounts"
                    :error="errors.activeAccounts"
                >
                    <template #icon>
                        <Users class="h-5 w-5 text-purple-500" />
                    </template>
                </MetricCard>
            </div>

            <!-- Chart Section -->
            <div class="flex-1 min-h-[400px]">
                <SalesChart 
                    :data="salesData?.values || {}" 
                    :loading="loading.salesChart"
                    :error="errors.salesChart"
                />
            </div>
        </div>
    </AppLayout>
</template>
