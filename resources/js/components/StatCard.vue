<script setup lang="ts">
defineProps<{
    label: string;
    value: string | number;
    isLoading?: boolean;
}>();
</script>

<template>
    <div class="stat-card">
        <div class="stat-card__content">
            <p class="stat-card__label">{{ label }}</p>
            <p v-if="!isLoading" class="stat-card__value">
                {{ typeof value === 'number' ? value.toLocaleString() : value }}
            </p>
            <div v-else class="stat-card__skeleton"></div>
        </div>
    </div>
</template>
