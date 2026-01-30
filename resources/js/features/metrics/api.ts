import type { DailySalesResponse, SingleMetricResponse } from './types';

const BASE = '/api/metrics';

async function fetchJson<T>(path: string): Promise<T> {
    const res = await fetch(`${BASE}${path}`, {
        headers: { Accept: 'application/json' },
    });

    if (!res.ok) {
        throw new Error(`Request failed (${res.status}) for ${path}`);
    }

    return (await res.json()) as T;
}

export const metricsApi = {
    monthlySales: () => fetchJson<SingleMetricResponse>('/monthly-sales'),
    openDeals: () => fetchJson<SingleMetricResponse>('/open-deals'),
    activeAccounts: () => fetchJson<SingleMetricResponse>('/active-accounts'),
    dailySales: () => fetchJson<DailySalesResponse>('/daily-sales'),
};
