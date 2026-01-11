<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { Loader2, Search, DollarSign, Calendar, Building2, Briefcase } from 'lucide-vue-next';
import { Input } from '@/components/ui/input';

interface Props {
    endpoint: string;
    startDate?: string;
    endDate?: string;
}

const props = withDefaults(defineProps<Props>(), {
    startDate: undefined,
    endDate: undefined,
});

interface SalesRecord {
    id: number;
    sale_date: string;
    amount: number;
    currency: string;
    product_category: string;
    account?: { // make account and deal safe just in case - maybe clients not fully onboarded? probs overthinking
        id: number;
        name: string;
        email: string;
    };
    deal?: {
        id: number;
        name: string;
    };
}

interface Pagination {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

// todo - maybe alter further to be more re-usable to tables in general for display and search

const loading = ref<boolean>(false);
const error = ref<string | null>(null);
const sales = ref<SalesRecord[]>([]);
const pagination = ref<Pagination | null>(null);
const currentPage = ref<number>(1);
const searchQuery = ref<string>('');
const searchTimeout = ref<number | null>(null);

// Format currency
const formatCurrency = (value: number): string => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(value);
};

// Format date
const formatDate = (dateString: string): string => {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

const fetchSales = async (page: number = 1, search: string = '') => {
    loading.value = true;
    error.value = null;

    try {
        const url = new URL(props.endpoint, window.location.origin);
        url.searchParams.append('page', page.toString());
        url.searchParams.append('per_page', '50');
        
        if (props.startDate) {
            url.searchParams.append('start_date', props.startDate);
        }
        if (props.endDate) {
            url.searchParams.append('end_date', props.endDate);
        }
        
        if (search.trim()) {
            url.searchParams.append('search', search.trim());
        }

        const response = await fetch(url.toString(), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error('Failed to fetch sales data');
        }

        const responseData = await response.json();
        sales.value = responseData.data || [];
        pagination.value = responseData.pagination || null;
        currentPage.value = page;
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'An error occurred';
        console.error(err);
        sales.value = [];
        pagination.value = null;
    } finally {
        loading.value = false;
    }
};

const goToPage = (page: number) => {
    if (page >= 1 && page <= (pagination.value?.last_page || 1)) {
        fetchSales(page, searchQuery.value);
    }
};

// Watch for search query changes and debounce API calls - prevent spamming the server...
watch(searchQuery, (newQuery) => {
    if (searchTimeout.value !== null) {
        clearTimeout(searchTimeout.value);
    }
    
    currentPage.value = 1;
    
    searchTimeout.value = window.setTimeout(() => {
        fetchSales(1, newQuery);
    }, 300);
});

onMounted(async () => {
    await fetchSales(1);
});
</script>

<template>
    <div class="w-full space-y-4">
        <!-- Search Bar -->
        <div class="relative">
            <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
                v-model="searchQuery"
                type="text"
                placeholder="Search by account name, email, or deal name..."
                class="w-full pl-9 pr-3"
            />
        </div>
        
        <!-- Loading State -->
        <div v-if="loading && sales.length === 0" class="flex h-[400px] items-center justify-center">
            <Loader2 class="h-6 w-6 animate-spin text-muted-foreground" />
        </div>
        
        <!-- Error State -->
        <div v-else-if="error" class="flex h-[400px] items-center justify-center">
            <p class="text-sm text-destructive">{{ error }}</p>
        </div>
        
        <!-- Empty State -->
        <div v-else-if="sales.length === 0 && !loading" class="flex h-[400px] items-center justify-center">
            <p class="text-sm text-muted-foreground">
                <span v-if="searchQuery.trim()">
                    No sales found matching "{{ searchQuery }}"
                </span>
                <span v-else>No sales data found</span>
            </p>
        </div>
        
        <!-- Sales Table/List -->
        <div v-else class="space-y-4">
            <!-- Desktop Table View -->
            <div class="hidden rounded-lg border md:block overflow-x-auto">
                <table class="w-full min-w-[800px]">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[15%]">
                                Date
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[25%]">
                                Account
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[20%]">
                                Deal
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[15%]">
                                Amount
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[15%]">
                                Category
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[10%]">
                                Currency
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="record in sales"
                            :key="record.id"
                            class="hover:bg-muted/50 transition-colors"
                        >
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <Calendar class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <span class="text-sm whitespace-nowrap">{{ formatDate(record.sale_date) }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div v-if="record.account" class="flex items-center gap-2 min-w-0">
                                    <Building2 class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <div class="min-w-0">
                                        <div class="font-medium truncate">{{ record.account.name }}</div>
                                        <div class="text-xs text-muted-foreground truncate">{{ record.account.email }}</div>
                                    </div>
                                </div>
                                <span v-else class="text-sm text-muted-foreground">N/A</span>
                            </td>
                            <td class="px-6 py-4">
                                <div v-if="record.deal" class="flex items-center gap-2 min-w-0">
                                    <Briefcase class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <span class="text-sm truncate">{{ record.deal.name }}</span>
                                </div>
                                <span v-else class="text-sm text-muted-foreground">N/A</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <DollarSign class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <span class="font-semibold">{{ formatCurrency(record.amount) }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm">{{ record.product_category || 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-sm uppercase">{{ record.currency || 'USD' }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="space-y-3 md:hidden">
                <div
                    v-for="record in sales"
                    :key="record.id"
                    class="rounded-lg border p-4 space-y-3"
                >
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Calendar class="h-4 w-4 text-muted-foreground" />
                            <span class="font-medium">{{ formatDate(record.sale_date) }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <DollarSign class="h-4 w-4 text-muted-foreground" />
                            <span class="font-semibold">{{ formatCurrency(record.amount) }}</span>
                        </div>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div v-if="record.account" class="flex items-center gap-2">
                            <Building2 class="h-4 w-4 text-muted-foreground" />
                            <div>
                                <div class="font-medium">{{ record.account.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ record.account.email }}</div>
                            </div>
                        </div>
                        <div v-if="record.deal" class="flex items-center gap-2">
                            <Briefcase class="h-4 w-4 text-muted-foreground" />
                            <span>{{ record.deal.name }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-muted-foreground">
                            <span>{{ record.product_category || 'N/A' }}</span>
                            <span>•</span>
                            <span class="uppercase">{{ record.currency || 'USD' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div
                v-if="pagination && pagination.last_page > 1"
                class="flex items-center justify-between border-t pt-4"
            >
                <div class="text-sm text-muted-foreground">
                    Showing {{ (currentPage - 1) * pagination.per_page + 1 }} to
                    {{ Math.min(currentPage * pagination.per_page, pagination.total) }} of
                    {{ pagination.total }} records
                    <span v-if="searchQuery.trim()"> matching "{{ searchQuery }}"</span>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        @click="goToPage(currentPage - 1)"
                        :disabled="currentPage === 1 || loading"
                        class="rounded-md border px-3 py-1.5 text-sm font-medium transition-colors hover:bg-muted disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        Previous
                    </button>
                    <span class="text-sm text-muted-foreground">
                        Page {{ currentPage }} of {{ pagination.last_page }}
                    </span>
                    <button
                        @click="goToPage(currentPage + 1)"
                        :disabled="currentPage === pagination.last_page || loading"
                        class="rounded-md border px-3 py-1.5 text-sm font-medium transition-colors hover:bg-muted disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        Next
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
