<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import Skeleton from '@/components/ui/skeleton/Skeleton.vue';
import {
    fetchMonthlySales,
    fetchOpenDeals,
    fetchActiveAccounts,
} from '@/api/metrics';
import { useSingleMetric } from '@/composables/useMetrics';
import { onMounted } from 'vue';

type MetricEndpoint = 'monthly-sales' | 'open-deals' | 'active-accounts';

const fetchers: Record<MetricEndpoint, () => Promise<{ label: string; value: number }>> = {
    'monthly-sales': fetchMonthlySales,
    'open-deals': fetchOpenDeals,
    'active-accounts': fetchActiveAccounts,
};

const props = withDefaults(
    defineProps<{
        endpoint: MetricEndpoint;
        /** Optional formatter for the value (e.g. currency). Default: number with locale string. */
        formatValue?: (value: number) => string;
    }>(),
    {
        formatValue: (value: number) => value.toLocaleString(),
    },
);

const { data, loading, error, refresh } = useSingleMetric(
    () => fetchers[props.endpoint](),
);

onMounted(() => refresh());
</script>

<template>
    <Card class="transition-shadow hover:shadow-md">
        <CardHeader class="pb-2">
            <CardTitle class="text-sm font-medium text-muted-foreground">
                <template v-if="loading">
                    <Skeleton class="h-4 w-24" />
                </template>
                <template v-else-if="error">
                    <span class="text-destructive">Error loading metric</span>
                </template>
                <template v-else>
                    {{ data?.label }}
                </template>
            </CardTitle>
        </CardHeader>
        <CardContent>
            <div class="text-2xl font-semibold tabular-nums tracking-tight">
                <template v-if="loading">
                    <Skeleton class="h-8 w-20" />
                </template>
                <template v-else-if="error">
                    —
                </template>
                <template v-else>
                    {{ data != null ? formatValue(data.value) : '—' }}
                </template>
            </div>
        </CardContent>
    </Card>
</template>
