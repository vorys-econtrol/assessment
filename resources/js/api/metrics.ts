/**
 * Metrics API client for sales insight platform.
 * Base path: /api/metrics (see README).
 */

const BASE = '/api/metrics';

export interface SingleMetricResponse {
    label: string;
    value: number;
}

export interface DailySalesResponse {
    label: string;
    /** Date string (Y-m-d) -> value */
    values: Record<string, number>;
}

export async function fetchMonthlySales(): Promise<SingleMetricResponse> {
    const res = await fetch(`${BASE}/monthly-sales`);
    if (!res.ok) throw new Error('Failed to fetch monthly sales');
    return res.json();
}

export async function fetchOpenDeals(): Promise<SingleMetricResponse> {
    const res = await fetch(`${BASE}/open-deals`);
    if (!res.ok) throw new Error('Failed to fetch open deals');
    return res.json();
}

export async function fetchActiveAccounts(): Promise<SingleMetricResponse> {
    const res = await fetch(`${BASE}/active-accounts`);
    if (!res.ok) throw new Error('Failed to fetch active accounts');
    return res.json();
}

export async function fetchDailySales(): Promise<DailySalesResponse> {
    const res = await fetch(`${BASE}/daily-sales`);
    if (!res.ok) throw new Error('Failed to fetch daily sales');
    return res.json();
}
