import { ref, type Ref } from 'vue';
import {
    fetchDailySales,
    type SingleMetricResponse,
    type DailySalesResponse,
} from '@/api/metrics';

export function useSingleMetric(
    fetcher: () => Promise<SingleMetricResponse>,
): {
    data: Ref<SingleMetricResponse | null>;
    loading: Ref<boolean>;
    error: Ref<Error | null>;
    refresh: () => Promise<void>;
} {
    const data = ref<SingleMetricResponse | null>(null);
    const loading = ref(true);
    const error = ref<Error | null>(null);

    async function refresh() {
        loading.value = true;
        error.value = null;
        try {
            data.value = await fetcher();
        } catch (e) {
            error.value = e instanceof Error ? e : new Error(String(e));
        } finally {
            loading.value = false;
        }
    }

    return { data, loading, error, refresh };
}

export function useDailySales(): {
    data: Ref<DailySalesResponse | null>;
    loading: Ref<boolean>;
    error: Ref<Error | null>;
    refresh: () => Promise<void>;
} {
    const data = ref<DailySalesResponse | null>(null);
    const loading = ref(true);
    const error = ref<Error | null>(null);

    async function refresh() {
        loading.value = true;
        error.value = null;
        try {
            data.value = await fetchDailySales();
        } catch (e) {
            error.value = e instanceof Error ? e : new Error(String(e));
        } finally {
            loading.value = false;
        }
    }

    return { data, loading, error, refresh };
}
