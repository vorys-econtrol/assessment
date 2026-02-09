<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import StatCard from '../components/StatCard.vue';
import SalesChart from '../components/SalesChart.vue';
import { getMetrics } from '@/lib/metrics';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

const monthlySales = ref<{ label: string; value: number } | null>(null);
const openDeals = ref<{ label: string; value: number } | null>(null);
const activeAccounts = ref<{ label: string; value: number } | null>(null);
const dailySales = ref<{ label: string; values: Record<string, number> } | null>(null);

const isLoading = ref(true);
const error = ref<string | null>(null);
const selectedDays = ref(30);
const useCustomDates = ref(false);

const today = new Date();
const thirtyDaysAgo = new Date(today.getTime() - 30 * 24 * 60 * 60 * 1000);

const startDate = ref<string>(thirtyDaysAgo.toISOString().split('T')[0]);
const endDate = ref<string>(today.toISOString().split('T')[0]);

const dayOptions = [7, 14, 30, 60, 90, 180, 365];

const fetchMetrics = async () => {
    try {
        isLoading.value = true;
        error.value = null;

        const data = await getMetrics({
            useCustomDates: useCustomDates.value,
            startDate: startDate.value,
            endDate: endDate.value,
            selectedDays: selectedDays.value,
        });

        monthlySales.value = data.monthlySales;
        openDeals.value = data.openDeals;
        activeAccounts.value = data.activeAccounts;
        dailySales.value = data.dailySales;
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'An error occurred';
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => {
    fetchMetrics();
});

watch(selectedDays, () => {
    if (!useCustomDates.value) {
        fetchMetrics();
    }
});

watch([startDate, endDate, useCustomDates], () => {
    fetchMetrics();
});
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="dashboard-container">
            <!-- Error State -->
            <div v-if="error" class="dashboard-error">
                <p class="dashboard-error__message">{{ error }}</p>
            </div>

            <!-- Metrics Cards -->
            <div class="dashboard-metrics">
                <StatCard
                    :label="monthlySales?.label || 'Monthly Sales'"
                    :value="monthlySales?.value || 0"
                    :is-loading="isLoading"
                />
                <StatCard
                    :label="openDeals?.label || 'Open Deals'"
                    :value="openDeals?.value || 0"
                    :is-loading="isLoading"
                />
                <StatCard
                    :label="activeAccounts?.label || 'Active Accounts'"
                    :value="activeAccounts?.value || 0"
                    :is-loading="isLoading"
                />
            </div>

            <!-- Sales Chart -->
            <div class="dashboard-chart-section">
                <div class="dashboard-chart-header">
                    <h2 class="dashboard-chart-title">Sales Analytics</h2>
                    <div class="dashboard-chart-controls">
                        <div v-if="!useCustomDates" class="dashboard-controls-group">
                            <select v-model.number="selectedDays" class="dashboard-select">
                                <option v-for="days in dayOptions" :key="days" :value="days">
                                    Last {{ days }} days
                                </option>
                            </select>
                        </div>
                        <div v-else class="dashboard-date-range">
                            <input
                                v-model="startDate"
                                type="date"
                                class="dashboard-input"
                                :max="endDate"
                            />
                            <span class="dashboard-date-separator">to</span>
                            <input
                                v-model="endDate"
                                type="date"
                                class="dashboard-input"
                                :min="startDate"
                                :max="new Date().toISOString().split('T')[0]"
                            />
                        </div>
                        <button
                            @click="useCustomDates = !useCustomDates"
                            class="dashboard-toggle-btn"
                            :title="useCustomDates ? 'Use preset days' : 'Use custom dates'"
                        >
                            {{ useCustomDates ? 'Preset' : 'Custom' }}
                        </button>
                    </div>
                </div>
                <SalesChart
                    v-if="dailySales"
                    :label="dailySales.label"
                    :values="dailySales.values"
                    :is-loading="isLoading"
                />
            </div>
        </div>
    </AppLayout>
</template>
