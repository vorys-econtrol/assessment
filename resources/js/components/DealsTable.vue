<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { Loader2, Search, DollarSign, Calendar, Building2, Briefcase, Tag } from 'lucide-vue-next';
import { Input } from '@/components/ui/input';

interface Props {
    endpoint: string;
}

const props = defineProps<Props>();

interface Deal {
    id: number;
    name: string;
    amount: number;
    stage: string;
    status: string;
    created_at: string;
    closed_at: string | null;
    account?: {
        id: number;
        name: string;
        email: string;
    };
}

interface Pagination {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

const loading = ref<boolean>(false);
const error = ref<string | null>(null);
const deals = ref<Deal[]>([]);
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

// Format relative date
// todo optimize me - maybe a table or object for fast lookups and easier readability 
const formatRelativeDate = (dateString: string): string => {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));

    if (diffDays === 0) {
        return 'Today';
    } else if (diffDays === 1) {
        return 'Yesterday';
    } else if (diffDays < 7) {
        return `${diffDays} days ago`;
    } else if (diffDays < 30) {
        const weeks = Math.floor(diffDays / 7);
        return weeks === 1 ? '1 week ago' : `${weeks} weeks ago`;
    } else {
        return formatDate(dateString);
    }
};

// Get stage badge color
const getStageColor = (stage: string): string => {
    const stageColors: Record<string, string> = {
        prospecting: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
        negotiation: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
        closed_won: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        closed_lost: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
    };
    return stageColors[stage] || 'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-400';
};

const fetchDeals = async (page: number = 1, search: string = '') => {
    loading.value = true;
    error.value = null;

    try {
        const url = new URL(props.endpoint, window.location.origin);
        url.searchParams.append('page', page.toString());
        url.searchParams.append('per_page', '50');
        
        if (search.trim()) {
            url.searchParams.append('search', search.trim());
        }

        const response = await fetch(url.toString(), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error('Failed to fetch deals');
        }

        const responseData = await response.json();
        deals.value = responseData.data || [];
        pagination.value = responseData.pagination || null;
        currentPage.value = page;
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'An error occurred';
        console.error(err);
        deals.value = [];
        pagination.value = null;
    } finally {
        loading.value = false;
    }
};

const goToPage = (page: number) => {
    if (page >= 1 && page <= (pagination.value?.last_page || 1)) {
        fetchDeals(page, searchQuery.value);
    }
};

// Watch for search query changes and debounce API calls
watch(searchQuery, (newQuery) => {
    if (searchTimeout.value !== null) {
        clearTimeout(searchTimeout.value);
    }
    
    currentPage.value = 1;
    
    searchTimeout.value = window.setTimeout(() => {
        fetchDeals(1, newQuery);
    }, 300);
});

onMounted(async () => {
    await fetchDeals(1);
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
                placeholder="Search by deal name, account name, or email..."
                class="w-full pl-9 pr-3"
            />
        </div>
        
        <!-- Loading State -->
        <div v-if="loading && deals.length === 0" class="flex h-[400px] items-center justify-center">
            <Loader2 class="h-6 w-6 animate-spin text-muted-foreground" />
        </div>
        
        <!-- Error State -->
        <div v-else-if="error" class="flex h-[400px] items-center justify-center">
            <p class="text-sm text-destructive">{{ error }}</p>
        </div>
        
        <!-- Empty State -->
        <div v-else-if="deals.length === 0 && !loading" class="flex h-[400px] items-center justify-center">
            <p class="text-sm text-muted-foreground">
                <span v-if="searchQuery.trim()">
                    No deals found matching "{{ searchQuery }}"
                </span>
                <span v-else>No open deals found</span>
            </p>
        </div>
        
        <!-- Deals Table/List -->
        <div v-else class="space-y-4">
            <!-- Desktop Table View -->
            <div class="hidden rounded-lg border md:block overflow-x-auto">
                <table class="w-full min-w-[800px]">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[25%]">
                                Deal Name
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[25%]">
                                Account
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[15%]">
                                Amount
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[15%]">
                                Stage
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[20%]">
                                Created
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="deal in deals"
                            :key="deal.id"
                            class="hover:bg-muted/50 transition-colors"
                        >
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2 min-w-0">
                                    <Briefcase class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <span class="font-medium truncate">{{ deal.name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div v-if="deal.account" class="flex items-center gap-2 min-w-0">
                                    <Building2 class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <div class="min-w-0">
                                        <div class="font-medium truncate">{{ deal.account.name }}</div>
                                        <div class="text-xs text-muted-foreground truncate">{{ deal.account.email }}</div>
                                    </div>
                                </div>
                                <span v-else class="text-sm text-muted-foreground">N/A</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <DollarSign class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <span class="font-semibold">{{ formatCurrency(deal.amount) }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap capitalize"
                                    :class="getStageColor(deal.stage)"
                                >
                                    <Tag class="h-3 w-3 mr-1" />
                                    {{ deal.stage.replace('_', ' ') }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <Calendar class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <span class="text-sm whitespace-nowrap" :title="formatDate(deal.created_at)">
                                        {{ formatRelativeDate(deal.created_at) }}
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="space-y-3 md:hidden">
                <div
                    v-for="deal in deals"
                    :key="deal.id"
                    class="rounded-lg border p-4 space-y-3"
                >
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Briefcase class="h-4 w-4 text-muted-foreground" />
                            <span class="font-medium">{{ deal.name }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <DollarSign class="h-4 w-4 text-muted-foreground" />
                            <span class="font-semibold">{{ formatCurrency(deal.amount) }}</span>
                        </div>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div v-if="deal.account" class="flex items-center gap-2">
                            <Building2 class="h-4 w-4 text-muted-foreground" />
                            <div>
                                <div class="font-medium">{{ deal.account.name }}</div>
                                <div class="text-xs text-muted-foreground">{{ deal.account.email }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <Tag class="h-4 w-4 text-muted-foreground" />
                            <span
                                class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium capitalize"
                                :class="getStageColor(deal.stage)"
                            >
                                {{ deal.stage.replace('_', ' ') }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2 text-muted-foreground">
                            <Calendar class="h-4 w-4" />
                            <span :title="formatDate(deal.created_at)">
                                {{ formatRelativeDate(deal.created_at) }}
                            </span>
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
                    {{ pagination.total }} deals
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
