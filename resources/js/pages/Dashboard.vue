<script setup lang="ts">
import { ref } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import MetricCard from '@/components/MetricCard.vue';
import MetricDetailsModal from '@/components/MetricDetailsModal.vue';
import DashboardSalesChart from '@/components/DashboardSalesChart.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import { DollarSign, Briefcase, Users } from 'lucide-vue-next';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

type MetricType = 'monthly-sales' | 'open-deals' | 'active-accounts' | null;

const modalOpen = ref<boolean>(false);
const activeMetric = ref<MetricType>(null);
const activeMetricTitle = ref<string>('');

const openMetricDetails = (metricType: MetricType, title: string) => {
    activeMetric.value = metricType;
    activeMetricTitle.value = title;
    modalOpen.value = true;
};
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
        >
            <div class="grid auto-rows-min gap-4 md:grid-cols-3">
                <MetricCard
                    endpoint="/api/metrics/monthly-sales"
                    :icon="DollarSign"
                    color-scheme="sales"
                    :format-as-currency="true"
                    @details="openMetricDetails('monthly-sales', 'Monthly Sales')"
                >
                    <template #title>Monthly Sales</template>
                </MetricCard>

                <MetricCard
                    endpoint="/api/metrics/open-deals"
                    :icon="Briefcase"
                    color-scheme="deals"
                    @details="openMetricDetails('open-deals', 'Open Deals')"
                >
                    <template #title>Open Deals</template>
                </MetricCard>

                <MetricCard
                    endpoint="/api/metrics/active-accounts"
                    :icon="Users"
                    color-scheme="accounts"
                    @details="openMetricDetails('active-accounts', 'Active Accounts')"
                >
                    <template #title>Active Accounts</template>
                </MetricCard>
            </div>
            
            <MetricDetailsModal
                v-model:open="modalOpen"
                :metric-type="activeMetric"
                :title="activeMetricTitle"
                :format-as-currency="activeMetric === 'monthly-sales'"
            />
            
            <!-- Main Sales Chart -->
            <DashboardSalesChart />
        </div>
    </AppLayout>
</template>
