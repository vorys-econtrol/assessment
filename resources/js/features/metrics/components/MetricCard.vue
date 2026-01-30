<script setup lang="ts">
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { computed } from 'vue';

type Format = 'number' | 'currency';

const props = withDefaults(
    defineProps<{
        label: string;
        value?: number | null;
        loading?: boolean;
        error?: string | null;
        format?: Format;
    }>(),
    { loading: false, error: null, value: null, format: 'number' },
);

const formatted = computed(() => {
    if (props.value == null) return '—';
    if (props.format === 'currency') {
        return new Intl.NumberFormat(undefined, {
            style: 'currency',
            currency: 'USD',
            maximumFractionDigits: 0,
        }).format(props.value);
    }
    return new Intl.NumberFormat(undefined).format(props.value);
});
</script>

<template>
    <Card class="py-4">
        <CardHeader class="pb-2">
            <CardTitle class="text-sm font-medium text-muted-foreground">
                {{ label }}
            </CardTitle>
        </CardHeader>

        <CardContent>
            <Skeleton v-if="loading" class="h-8 w-32" />
            <div v-else-if="error" class="text-sm text-destructive">
                Failed to load
            </div>
            <div v-else class="text-3xl font-semibold tracking-tight">
                {{ formatted }}
            </div>
        </CardContent>
    </Card>
</template>
