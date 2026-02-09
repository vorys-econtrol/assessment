export type MetricData = {
    monthlySales: { label: string; value: number } | null;
    openDeals: { label: string; value: number } | null;
    activeAccounts: { label: string; value: number } | null;
    dailySales: { label: string; values: Record<string, number> } | null;
};

export async function getMetrics(options: {
    useCustomDates: boolean;
    startDate: string;
    endDate: string;
    selectedDays: number;
}): Promise<MetricData> {
    const { useCustomDates, startDate, endDate, selectedDays } = options;

    const monthlySalesUrl = new URL('/api/metrics/monthly-sales', window.location.origin);
    const openDealsUrl = new URL('/api/metrics/open-deals', window.location.origin);
    const activeAccountsUrl = new URL('/api/metrics/active-accounts', window.location.origin);
    const dailySalesUrl = new URL('/api/metrics/daily-sales', window.location.origin);

    if (useCustomDates) {
        monthlySalesUrl.searchParams.append('start_date', startDate);
        monthlySalesUrl.searchParams.append('end_date', endDate);

        openDealsUrl.searchParams.append('start_date', startDate);
        openDealsUrl.searchParams.append('end_date', endDate);

        activeAccountsUrl.searchParams.append('start_date', startDate);
        activeAccountsUrl.searchParams.append('end_date', endDate);

        dailySalesUrl.searchParams.append('start_date', startDate);
        dailySalesUrl.searchParams.append('end_date', endDate);
    } else {
        monthlySalesUrl.searchParams.append('days', String(selectedDays));
        openDealsUrl.searchParams.append('days', String(selectedDays));
        activeAccountsUrl.searchParams.append('days', String(selectedDays));
        dailySalesUrl.searchParams.append('days', String(selectedDays));
    }

    const [monthlyRes, openDealsRes, activeAccountsRes, dailyRes] = await Promise.all([
        fetch(monthlySalesUrl.toString()),
        fetch(openDealsUrl.toString()),
        fetch(activeAccountsUrl.toString()),
        fetch(dailySalesUrl.toString()),
    ]);

    if (!monthlyRes.ok || !openDealsRes.ok || !activeAccountsRes.ok || !dailyRes.ok) {
        throw new Error('Failed to fetch metrics');
    }

    const [monthlyData, openDealsData, activeAccountsData, dailyData] = await Promise.all([
        monthlyRes.json(),
        openDealsRes.json(),
        activeAccountsRes.json(),
        dailyRes.json(),
    ]);

    return {
        monthlySales: monthlyData ?? null,
        openDeals: openDealsData ?? null,
        activeAccounts: activeAccountsData ?? null,
        dailySales: dailyData ?? null,
    };
}
