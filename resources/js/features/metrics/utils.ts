import type { DailySalesPoint } from './types';

export function toDailySalesPoints(
    values: Record<string, number>,
): DailySalesPoint[] {
    return Object.entries(values)
        .map(([date, value]) => ({ date, value }))
        .sort((a, b) => a.date.localeCompare(b.date)); // ISO dates sort correctly
}

export function takeLastDays(
    points: DailySalesPoint[],
    days: number,
): DailySalesPoint[] {
    return points.slice(Math.max(0, points.length - days));
}
