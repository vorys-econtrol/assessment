import axios from 'axios';

export interface Metric {
    label: string;
    value: number | string;
}

export interface DailySalesData {
    label: string;
    values: Record<string, number>;
}

const api = axios.create({
    baseURL: '/api/metrics',
});

export const fetchMonthlySales = async (): Promise<Metric> => {
    const response = await api.get('/monthly-sales');
    return response.data;
};

export const fetchOpenDeals = async (): Promise<Metric> => {
    const response = await api.get('/open-deals');
    return response.data;
};

export const fetchActiveAccounts = async (): Promise<Metric> => {
    const response = await api.get('/active-accounts');
    return response.data;
};

export const fetchDailySales = async (): Promise<DailySalesData> => {
    const response = await api.get('/daily-sales');
    return response.data;
};
