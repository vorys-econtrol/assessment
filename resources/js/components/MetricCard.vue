<script setup lang="ts">
import { ref, onMounted } from 'vue';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

interface Props {
    endpoint: string;
}

const props = defineProps<Props>();

const label = ref<string>('');
const value = ref<number | null>(null);
const loading = ref<boolean>(true);
const error = ref<string | null>(null);

const fetchMetric = async () => {
    loading.value = true;
    error.value = null;

    try {
        const response = await fetch(props.endpoint);
        if (!response.ok) {
            throw new Error(`Failed to fetch metric: ${response.statusText}`);
        }

        const data = await response.json();
        label.value = data.label;
        value.value = data.value;
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'An error occurred';
    } finally {
        loading.value = false;
    }
};

onMounted(() => {
    fetchMetric();
});
</script>

<template>
    <Card>
        <CardHeader class="pb-2">
            <CardTitle class="text-sm font-medium text-muted-foreground">
                {{ loading ? 'Loading...' : label }}
            </CardTitle>
        </CardHeader>
        <CardContent>
            <div v-if="loading" class="text-2xl font-bold text-muted-foreground">
                --
            </div>
            <div v-else-if="error" class="text-sm text-destructive">
                {{ error }}
            </div>
            <div v-else class="text-3xl font-bold">
                {{ value?.toLocaleString() }}
            </div>
        </CardContent>
    </Card>
</template>
