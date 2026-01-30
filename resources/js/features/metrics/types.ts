export type SingleMetricResponse = {
    label: string;
    value: number;
};

export type DailySalesResponse = {
    label: string;
    values: Record<string, number>; // date -> value
};

export type DailySalesPoint = {
    date: string;
    value: number;
};
