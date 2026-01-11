<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Calendar } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

interface Props {
    modelValue: string;
    placeholder?: string;
    label?: string;
}

const props = withDefaults(defineProps<Props>(), {
    placeholder: 'Select date',
    label: undefined,
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const isOpen = ref<boolean>(false);
const selectedDate = ref<Date | null>(props.modelValue ? new Date(props.modelValue) : null);
const currentMonth = ref<Date>(new Date());
const today = new Date();

// Watch for external changes to modelValue
watch(() => props.modelValue, (newValue) => {
    if (newValue && newValue.trim() !== '') {
        const date = new Date(newValue);
        if (!isNaN(date.getTime())) {
            selectedDate.value = date;
            currentMonth.value = new Date(newValue);
        }
    } else {
        selectedDate.value = null;
    }
}, { immediate: true });

// Format date for display
const formatDate = (date: Date | null): string => {
    if (!date) return '';
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).replace(/\//g, '-').split('-').reverse().join('-'); // Convert to YYYY-MM-DD
};

// Format date for input value (YYYY-MM-DD)
const formatDateInput = (date: Date | null): string => {
    if (!date) return '';
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
};

// Get days in month
const daysInMonth = computed(() => {
    const year = currentMonth.value.getFullYear();
    const month = currentMonth.value.getMonth();
    return new Date(year, month + 1, 0).getDate();
});

// Get first day of month (0 = Sunday, 1 = Monday, etc.)
const firstDayOfMonth = computed(() => {
    const year = currentMonth.value.getFullYear();
    const month = currentMonth.value.getMonth();
    return new Date(year, month, 1).getDay();
});

// Generate calendar days
const calendarDays = computed(() => {
    const days: Array<{ date: Date; isCurrentMonth: boolean; isToday: boolean; isSelected: boolean }> = [];
    
    // Previous month days
    const prevMonth = new Date(currentMonth.value.getFullYear(), currentMonth.value.getMonth() - 1, 0);
    const prevMonthDays = prevMonth.getDate();
    for (let i = firstDayOfMonth.value - 1; i >= 0; i--) {
        const date = new Date(currentMonth.value.getFullYear(), currentMonth.value.getMonth() - 1, prevMonthDays - i);
        days.push({
            date,
            isCurrentMonth: false,
            isToday: isSameDay(date, today),
            isSelected: selectedDate.value ? isSameDay(date, selectedDate.value) : false,
        });
    }
    
    // Current month days
    for (let i = 1; i <= daysInMonth.value; i++) {
        const date = new Date(currentMonth.value.getFullYear(), currentMonth.value.getMonth(), i);
        days.push({
            date,
            isCurrentMonth: true,
            isToday: isSameDay(date, today),
            isSelected: selectedDate.value ? isSameDay(date, selectedDate.value) : false,
        });
    }
    
    // Next month days to fill the grid
    const totalCells = Math.ceil(days.length / 7) * 7;
    const remainingDays = totalCells - days.length;
    for (let i = 1; i <= remainingDays; i++) {
        const date = new Date(currentMonth.value.getFullYear(), currentMonth.value.getMonth() + 1, i);
        days.push({
            date,
            isCurrentMonth: false,
            isToday: isSameDay(date, today),
            isSelected: selectedDate.value ? isSameDay(date, selectedDate.value) : false,
        });
    }
    
    return days;
});

// Check if two dates are the same day
const isSameDay = (date1: Date, date2: Date): boolean => {
    return date1.getFullYear() === date2.getFullYear() &&
           date1.getMonth() === date2.getMonth() &&
           date1.getDate() === date2.getDate();
};

// Month and year display
const monthYearDisplay = computed(() => {
    return currentMonth.value.toLocaleDateString('en-US', {
        month: 'long',
        year: 'numeric',
    });
});

// Navigate months
const previousMonth = () => {
    currentMonth.value = new Date(currentMonth.value.getFullYear(), currentMonth.value.getMonth() - 1, 1);
};

const nextMonth = () => {
    currentMonth.value = new Date(currentMonth.value.getFullYear(), currentMonth.value.getMonth() + 1, 1);
};

const goToToday = () => {
    currentMonth.value = new Date();
    selectedDate.value = new Date();
    emit('update:modelValue', formatDateInput(new Date()));
    isOpen.value = false;
};

// Select date
const selectDate = (date: Date) => {
    selectedDate.value = date;
    emit('update:modelValue', formatDateInput(date));
    isOpen.value = false;
};


// Close on outside click
const datePickerRef = ref<HTMLElement | null>(null);

const closeOnOutsideClick = (event: MouseEvent) => {
    const target = event.target as HTMLElement;
    if (datePickerRef.value && !datePickerRef.value.contains(target)) {
        isOpen.value = false;
    }
};

watch(isOpen, (open) => {
    if (open) {
        // Use setTimeout to avoid immediate closure
        setTimeout(() => {
            document.addEventListener('click', closeOnOutsideClick);
        }, 0);
    } else {
        document.removeEventListener('click', closeOnOutsideClick);
    }
});
</script>

<template>
    <div ref="datePickerRef" class="date-picker-container relative w-full">
        <label v-if="label" class="text-sm font-medium mb-2 block">{{ label }}</label>
        <div class="relative">
            <Input
                :model-value="formatDateInput(selectedDate)"
                :placeholder="placeholder"
                type="text"
                readonly
                class="pr-10 cursor-pointer"
                @click="isOpen = !isOpen"
            />
            <Button
                type="button"
                variant="ghost"
                size="sm"
                class="absolute right-0 top-0 h-full px-3 py-2 hover:bg-transparent"
                @click.stop="isOpen = !isOpen"
            >
                <Calendar class="h-4 w-4 text-muted-foreground" />
            </Button>
            
            <!-- Calendar Popup -->
            <div
                v-if="isOpen"
                class="absolute z-50 mt-2 w-[280px] rounded-md border bg-popover p-3 shadow-md"
                @click.stop
            >
                <!-- Calendar Header -->
                <div class="flex items-center justify-between mb-3">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="h-7 w-7 p-0"
                        @click="previousMonth"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Button>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-medium">{{ monthYearDisplay }}</span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-7 px-2 text-xs"
                            @click="goToToday"
                        >
                            Today
                        </Button>
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="h-7 w-7 p-0"
                        @click="nextMonth"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </Button>
                </div>
                
                <!-- Calendar Days Header -->
                <div class="grid grid-cols-7 gap-1 mb-2">
                    <div
                        v-for="day in ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']"
                        :key="day"
                        class="text-center text-xs font-medium text-muted-foreground p-1"
                    >
                        {{ day }}
                    </div>
                </div>
                
                <!-- Calendar Grid -->
                <div class="grid grid-cols-7 gap-1">
                    <button
                        v-for="(day, index) in calendarDays"
                        :key="index"
                        type="button"
                        :class="cn(
                            'h-9 w-9 rounded-md text-sm transition-colors',
                            'hover:bg-accent hover:text-accent-foreground',
                            !day.isCurrentMonth && 'text-muted-foreground opacity-50',
                            day.isToday && 'bg-accent font-semibold',
                            day.isSelected && 'bg-primary text-primary-foreground hover:bg-primary hover:text-primary-foreground'
                        )"
                        @click="selectDate(day.date)"
                    >
                        {{ day.date.getDate() }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
