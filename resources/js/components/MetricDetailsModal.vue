<script setup lang="ts">
import { computed } from 'vue';
import SalesDataTable from '@/components/SalesDataTable.vue';
import DealsTable from '@/components/DealsTable.vue';
import AccountsList from '@/components/AccountsList.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

interface Props {
    open: boolean;
    metricType: 'monthly-sales' | 'open-deals' | 'active-accounts' | null;
    title: string;
    formatAsCurrency?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    formatAsCurrency: false,
});

const emit = defineEmits<{
    'update:open': [value: boolean];
}>();

const isOpen = computed({
    get: () => props.open,
    set: (value) => emit('update:open', value),
});

// Get the appropriate endpoint and date range for each metric type
const salesDataEndpoint = computed(() => {
    if (props.metricType === 'monthly-sales') {
        return '/api/metrics/daily-sales/list';
    }
    return '';
});

const salesDataStartDate = computed(() => {
    if (props.metricType === 'monthly-sales') {
        const now = new Date();
        const startDate = new Date(now.getFullYear(), now.getMonth(), 1);
        return startDate.toISOString().split('T')[0];
    }
    return undefined;
});

const salesDataEndDate = computed(() => {
    if (props.metricType === 'monthly-sales') {
        const now = new Date();
        const endDate = new Date(now.getFullYear(), now.getMonth() + 1, 0);
        return endDate.toISOString().split('T')[0];
    }
    return undefined;
});

const dealsEndpoint = computed(() => {
    return props.metricType === 'open-deals' ? '/api/metrics/open-deals/list' : '';
});

const accountsEndpoint = computed(() => {
    return props.metricType === 'active-accounts' ? '/api/metrics/active-accounts/list' : '';
});
</script>

<template>
    <Dialog v-model:open="isOpen">
        <DialogContent 
            :class="[
                'max-h-[90vh] overflow-y-auto',
                'max-w-6xl sm:max-w-6xl md:max-w-6xl lg:max-w-6xl w-[95vw]'
            ]"
        >
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription class="sr-only">
                    View detailed information for {{ title }}
                </DialogDescription>
            </DialogHeader>
            <div class="mt-4">
                <SalesDataTable
                    v-if="salesDataEndpoint && metricType === 'monthly-sales'"
                    :endpoint="salesDataEndpoint"
                    :start-date="salesDataStartDate"
                    :end-date="salesDataEndDate"
                />
                <DealsTable
                    v-else-if="dealsEndpoint && metricType === 'open-deals'"
                    :endpoint="dealsEndpoint"
                />
                <AccountsList
                    v-else-if="accountsEndpoint && metricType === 'active-accounts'"
                    :endpoint="accountsEndpoint"
                />
            </div>
        </DialogContent>
    </Dialog>
</template>
