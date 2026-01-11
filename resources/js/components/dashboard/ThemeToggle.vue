<script setup lang="ts">
import { useAppearance } from '@/composables/useAppearance';
import { Moon, Sun } from 'lucide-vue-next';
import { computed } from 'vue';

const { appearance, updateAppearance } = useAppearance();

// Toggle between light and dark (ignoring system for the simple toggle, or cycling)
// Requirement says "Light/Dark" theme toggle.
const isDark = computed(() => appearance.value === 'dark');

const toggleTheme = () => {
    const newTheme = isDark.value ? 'light' : 'dark';
    updateAppearance(newTheme);
};
</script>

<template>
    <button
        class="theme-toggle flex items-center gap-2 rounded-full border border-gray-200 bg-white/50 px-3 py-1.5 shadow-sm backdrop-blur-sm transition-all hover:bg-white hover:shadow-md dark:border-gray-700 dark:bg-gray-800/50 dark:hover:bg-gray-800"
        @click="toggleTheme"
        :aria-pressed="isDark"
        aria-label="Toggle Dark Mode"
    >
        <div class="relative h-5 w-5 overflow-hidden">
             <!-- Sun Icon -->
            <Sun
                class="absolute inset-0 h-full w-full rotate-0 transition-all duration-500 ease-in-out dark:-rotate-90 dark:scale-0"
            />
            <!-- Moon Icon -->
            <Moon
                class="absolute inset-0 h-full w-full rotate-90 scale-0 transition-all duration-500 ease-in-out dark:rotate-0 dark:scale-100"
            />
        </div>
        <span class="text-sm font-medium hidden sm:inline-block">
            {{ isDark ? 'Dark' : 'Light' }}
        </span>
    </button>
</template>

<style scoped>
/* Scoped styles if any extra needed beyond dashboard.scss */
</style>
