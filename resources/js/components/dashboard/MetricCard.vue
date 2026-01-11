<script setup lang="ts">
import { AlertCircle } from 'lucide-vue-next';

interface Props {
    label?: string;
    value?: string | number;
    loading?: boolean;
    error?: boolean;
}

defineProps<Props>();
</script>

<template>
    <div class="dashboard-card group relative overflow-hidden">
        <!-- Loading State -->
        <div v-if="loading" class="animate-pulse space-y-3">
            <div class="h-4 w-1/2 rounded bg-gray-200 dark:bg-gray-700"></div>
            <div class="h-8 w-24 rounded bg-gray-200 dark:bg-gray-700"></div>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="flex flex-col items-center justify-center py-2 text-center text-red-500">
            <AlertCircle class="h-8 w-8 mb-2 opacity-80" />
            <span class="text-xs font-medium">Failed to load data</span>
        </div>

        <!-- Content State -->
        <div v-else>
            <div class="dashboard-card__header">
                <h3 class="dashboard-card__title">{{ label }}</h3>
                <slot name="icon"></slot>
            </div>
            <div class="dashboard-card__value">
                {{ value }}
            </div>
            
            <!-- Optional decorative element for "wow" factor -->
             <div class="absolute -right-4 -bottom-4 h-24 w-24 rounded-full bg-blue-500/10 blur-2xl transition-all group-hover:bg-blue-500/20 dark:bg-blue-400/10 dark:group-hover:bg-blue-400/20 pointer-events-none"></div>
        </div>
    </div>
</template>
