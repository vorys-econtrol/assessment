import { onMounted, ref } from 'vue';
import { metricsApi } from './api';
import type { DailySalesResponse, SingleMetricResponse } from './types';

export function useMetricsDashboard() {
    const loading = ref(true);
    const error = ref<string | null>(null);

    const monthlySales = ref<SingleMetricResponse | null>(null);
    const openDeals = ref<SingleMetricResponse | null>(null);
    const activeAccounts = ref<SingleMetricResponse | null>(null);
    const dailySales = ref<DailySalesResponse | null>(null);

    async function refresh() {
        loading.value = true;
        error.value = null;

        try {
            const [m, o, a, d] = await Promise.all([
                metricsApi.monthlySales(),
                metricsApi.openDeals(),
                metricsApi.activeAccounts(),
                metricsApi.dailySales(),
            ]);

            monthlySales.value = m;
            openDeals.value = o;
            activeAccounts.value = a;
            dailySales.value = d;
        } catch (e) {
            error.value =
                e instanceof Error ? e.message : 'Failed to load metrics';
        } finally {
            loading.value = false;
        }
    }

    onMounted(() => void refresh());

    return {
        loading,
        error,
        monthlySales,
        openDeals,
        activeAccounts,
        dailySales,
        refresh,
    };
}
