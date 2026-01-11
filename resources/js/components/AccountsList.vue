<script setup lang="ts">
import { ref, onMounted, computed, watch } from 'vue';
import { Loader2, Mail, User, Clock, Search } from 'lucide-vue-next';
import { Input } from '@/components/ui/input';

interface Props {
    endpoint: string;
}

const props = defineProps<Props>();

interface Account {
    id: number;
    name: string;
    email: string;
    status: string;
    last_active_at: string;
}

interface Pagination {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

const loading = ref<boolean>(false);
const error = ref<string | null>(null);
const accounts = ref<Account[]>([]);
const pagination = ref<Pagination | null>(null);
const currentPage = ref<number>(1);
const searchQuery = ref<string>('');
const searchTimeout = ref<number | null>(null);

// Format date relative to now (e.g., "2 days ago")
// to be optimized later 
const formatRelativeDate = (dateString: string): string => {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));

    if (diffDays === 0) {
        const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
        if (diffHours === 0) {
            const diffMins = Math.floor(diffMs / (1000 * 60));
            return diffMins <= 1 ? 'Just now' : `${diffMins} minutes ago`;
        }
        return diffHours === 1 ? '1 hour ago' : `${diffHours} hours ago`;
    } else if (diffDays === 1) {
        return 'Yesterday';
    } else if (diffDays < 7) {
        return `${diffDays} days ago`;
    } else if (diffDays < 30) {
        const weeks = Math.floor(diffDays / 7);
        return weeks === 1 ? '1 week ago' : `${weeks} weeks ago`;
    } else {
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }
};

// Format full date for tooltip
const formatFullDate = (dateString: string): string => {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const fetchAccounts = async (page: number = 1, search: string = '') => {
    loading.value = true;
    error.value = null;

    try {
        const url = new URL(props.endpoint, window.location.origin);
        url.searchParams.append('page', page.toString());
        url.searchParams.append('per_page', '50');
        
        // Add search parameter if provided
        if (search.trim()) {
            url.searchParams.append('search', search.trim());
        }

        const response = await fetch(url.toString(), {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error('Failed to fetch accounts');
        }

        const responseData = await response.json();
        accounts.value = responseData.data || [];
        pagination.value = responseData.pagination || null;
        currentPage.value = page;
    } catch (err) {
        error.value = err instanceof Error ? err.message : 'An error occurred';
        console.error(err);
        accounts.value = [];
        pagination.value = null;
    } finally {
        loading.value = false;
    }
};

const goToPage = (page: number) => {
    if (page >= 1 && page <= (pagination.value?.last_page || 1)) {
        fetchAccounts(page, searchQuery.value);
    }
};

// Watch for search query changes and debounce API calls
watch(searchQuery, (newQuery) => {
    // Clear existing timeout
    if (searchTimeout.value !== null) {
        clearTimeout(searchTimeout.value);
    }
    
    // Reset to page 1 when searching
    currentPage.value = 1;
    
    // Debounce search - wait 300ms after user stops typing
    searchTimeout.value = window.setTimeout(() => {
        fetchAccounts(1, newQuery);
    }, 300);
});

onMounted(async () => {
    await fetchAccounts(1);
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
                placeholder="Search by account name or email..."
                class="w-full pl-9 pr-3"
            />
        </div>
        
        <!-- Loading State -->
        <div v-if="loading && accounts.length === 0" class="flex h-[400px] items-center justify-center">
            <Loader2 class="h-6 w-6 animate-spin text-muted-foreground" />
        </div>
        
        <!-- Error State -->
        <div v-else-if="error" class="flex h-[400px] items-center justify-center">
            <p class="text-sm text-destructive">{{ error }}</p>
        </div>
        
        <!-- Empty State -->
        <div v-else-if="accounts.length === 0 && !loading" class="flex h-[400px] items-center justify-center">
            <p class="text-sm text-muted-foreground">
                <span v-if="searchQuery.trim()">
                    No accounts found matching "{{ searchQuery }}"
                </span>
                <span v-else>No active accounts found</span>
            </p>
        </div>
        
        <!-- Accounts Table/List -->
        <div v-else class="space-y-4">
            <!-- Desktop Table View -->
            <div class="hidden rounded-lg border md:block">
                <table class="w-full">
                    <thead class="bg-muted/50">
                        <tr>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[30%]">
                                Account Name
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[35%]">
                                Email
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[20%]">
                                Last Active
                            </th>
                            <th class="px-6 py-4 text-left text-sm font-medium text-muted-foreground w-[15%]">
                                Status
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="account in accounts"
                            :key="account.id"
                            class="hover:bg-muted/50 transition-colors"
                        >
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2 min-w-0">
                                    <User class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <span class="font-medium truncate">{{ account.name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2 min-w-0">
                                    <Mail class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <a
                                        :href="`mailto:${account.email}`"
                                        class="text-primary hover:underline truncate"
                                    >
                                        {{ account.email }}
                                    </a>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <Clock class="h-4 w-4 flex-shrink-0 text-muted-foreground" />
                                    <span
                                        class="text-sm text-muted-foreground whitespace-nowrap"
                                        :title="formatFullDate(account.last_active_at)"
                                    >
                                        {{ formatRelativeDate(account.last_active_at) }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap"
                                    :class="{
                                        'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400':
                                            account.status === 'active',
                                    }"
                                >
                                    {{ account.status }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="space-y-3 md:hidden">
                <div
                    v-for="account in accounts"
                    :key="account.id"
                    class="rounded-lg border p-4 space-y-3"
                >
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <User class="h-4 w-4 text-muted-foreground" />
                            <span class="font-medium">{{ account.name }}</span>
                        </div>
                        <span
                            class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium"
                            :class="{
                                'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400':
                                    account.status === 'active',
                            }"
                        >
                            {{ account.status }}
                        </span>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center gap-2">
                            <Mail class="h-4 w-4 text-muted-foreground" />
                            <a
                                :href="`mailto:${account.email}`"
                                class="text-primary hover:underline"
                            >
                                {{ account.email }}
                            </a>
                        </div>
                        <div class="flex items-center gap-2">
                            <Clock class="h-4 w-4 text-muted-foreground" />
                            <span
                                class="text-muted-foreground"
                                :title="formatFullDate(account.last_active_at)"
                            >
                                {{ formatRelativeDate(account.last_active_at) }}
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
                    {{ pagination.total }} accounts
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
