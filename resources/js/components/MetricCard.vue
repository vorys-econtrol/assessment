<script setup lang="ts">
    import { ref, onMounted, computed } from 'vue';
    import { DollarSign, Users, Briefcase, ArrowUp, ArrowDown, Loader2 } from 'lucide-vue-next';
    import { cn } from '@/lib/utils';
    import { Card, CardContent, CardHeader, CardTitle, CardFooter } from '@/components/ui/card';
    import type { Component } from 'vue';

    interface Props {
        endpoint: string; 
        icon?: Component;
        colorScheme?: 'sales' | 'deals' | 'accounts';
        formatAsCurrency?: boolean;
    }
    const props = withDefaults(defineProps<Props>(), {
        formatAsCurrency: false,
    });
    
    defineEmits<{
        details: [];
    }>();
    
    interface MetricData {
        label: string;
        value: number;
        trend?: {
            direction: 'up' | 'down' | 'neutral';
            percentage: number;
        };
    }
    
    const data = ref<MetricData | null>(null);
    const loading = ref<boolean>(false);
    const error = ref<string | null>(null);
    
    // Format number as currency (USD)
    const formatCurrency = (value: number): string => {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(value);
    };
    
    // Format number with commas (for non-currency values)
    const formatNumber = (value: number): string => {
        return new Intl.NumberFormat('en-US').format(value);
    };
    
    // Computed formatted value
    const formattedValue = computed(() => {
        if (!data.value) return '';
        return props.formatAsCurrency 
            ? formatCurrency(data.value.value)
            : formatNumber(data.value.value);
    });
    
    const fetchMetricData = async () => {
        loading.value = true;
        error.value = null;

        try { 
            const response = await fetch(props.endpoint, { 
                headers: { Accept: 'application/json' },

            });

            if (!response.ok) { 
                throw new Error('Failed to fetch metric data');
            }

            const responseData = await response.json();
            // API returns: { label: string, value: number, trend?: {...} }
            data.value = responseData;

        } catch ( err) { 
            error.value = err instanceof Error ? err.message : 'An error occurred';
            console.error(err);
            data.value = null;
        } finally { 
            loading.value = false;
        }

    }
    onMounted(async () => { 
        await fetchMetricData();
    });

</script>
    
    <template>
        <Card>
                <CardHeader>
                    <CardTitle>
                        <slot name="title" />
                    </CardTitle>
                </CardHeader>
            
            <CardContent>
                <div v-if="loading" class="flex items-center justify-center py-8">
                    <Loader2 class="h-6 w-6 animate-spin text-muted-foreground" />
                </div>
                <div v-else-if="error" class="py-4 text-center text-sm text-destructive">
                    {{ error }}
                </div>
                <div v-else-if="data" class="space-y-2">
                    <div class="text-2xl font-bold">
                        {{ formattedValue }}
                    </div>
                    <div class="flex items-center justify-between">
                        <button
                            @click="$emit('details')"
                            class="text-sm font-medium text-primary hover:underline focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 rounded-sm"
                        >
                            see details
                        </button>
                    </div>
                    <div v-if="data.trend && data.trend.direction !== 'neutral'" class="flex items-center gap-1 pt-1">
                        <ArrowUp 
                            v-if="data.trend.direction === 'up'" 
                            class="h-4 w-4 text-green-500" 
                        />
                        <ArrowDown 
                            v-if="data.trend.direction === 'down'" 
                            class="h-4 w-4 text-red-500" 
                        />
                        <span 
                            :class="[
                                'text-sm font-medium',
                                data.trend.direction === 'up' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'
                            ]"
                        >
                            {{ data.trend.direction === 'up' ? '+' : '-' }}{{ data.trend.percentage }}%
                        </span>
                        <span class="text-xs text-muted-foreground">
                            {{ data.label === 'Monthly Sales' ? 'vs last month' : 'vs previous period' }}
                        </span>
                    </div>
                </div>
                <div v-else class="py-4 text-center text-sm text-muted-foreground">
                    No data available
                </div>
            </CardContent>
            <CardFooter>
                <slot name="footer" />
            </CardFooter>
        </Card>
    </template>
    