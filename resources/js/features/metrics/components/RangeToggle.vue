<script setup lang="ts">
import { Button } from '@/components/ui/button';

defineProps<{
    modelValue: number;
}>();

const emit = defineEmits<{
    (e: 'update:modelValue', value: number): void;
}>();

const ranges = [7, 14, 30];
</script>

<template>
    <div class="flex items-center gap-2">
        <Button
            v-for="r in ranges"
            :key="r"
            size="sm"
            :variant="modelValue === r ? 'default' : 'outline'"
            @click="emit('update:modelValue', r)"
        >
            {{ r }}d
        </Button>
    </div>
</template>
