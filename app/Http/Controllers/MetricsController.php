<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Deal;
use App\Models\SalesData;
use App\Services\MetricsCacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MetricsController extends Controller
{
    // just injecting the cache service here, nothing fancy
    public function __construct(
        private readonly MetricsCacheService $cacheService
    ) {}

    /**
     * grab monthly sales for the current month
     * throws it in redis cache so we don't hit the DB every time
     * also compares with last month to show trends
     */
    public function monthlySales(): JsonResponse
    {
        try {
            $data = $this->cacheService->remember('monthly_sales', function () {
                $now = now();
                $year = (int) $now->year;
                $month = (int) $now->month;

                // what did we sell this month?
                $currentTotal = (float) (SalesData::query()
                    ->whereYear('sale_date', $year)
                    ->whereMonth('sale_date', $month)
                    ->sum('amount') ?? 0);

                // and what about last month?
                $previousMonth = $now->copy()->subMonth();
                $previousYear = (int) $previousMonth->year;
                $previousMonthNum = (int) $previousMonth->month;

                $previousTotal = (float) (SalesData::query()
                    ->whereYear('sale_date', $previousYear)
                    ->whereMonth('sale_date', $previousMonthNum)
                    ->sum('amount') ?? 0);

                // figure out if we're going up or down
                $trend = null;
                if ($previousTotal > 0) {
                    $percentageChange = (($currentTotal - $previousTotal) / $previousTotal) * 100;
                    $trend = [
                        'direction' => $percentageChange >= 0 ? 'up' : 'down',
                        'percentage' => round(abs($percentageChange), 1),
                    ];
                } elseif ($currentTotal > 0 && $previousTotal === 0) {
                    // fresh sales, all growth from zero
                    $trend = [
                        'direction' => 'up',
                        'percentage' => 100.0,
                    ];
                } else {
                    // nothing to compare here
                    $trend = [
                        'direction' => 'neutral',
                        'percentage' => 0.0,
                    ];
                }

                return [
                    'label' => 'Monthly Sales',
                    'value' => $currentTotal,
                    'trend' => $trend,
                ];
            });

            return response()->json($data);
        } catch (\Exception $e) {
            Log::error('Error fetching monthly sales', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // oops, something broke. return zeros so we don't crash
            return response()->json([
                'label' => 'Monthly Sales',
                'value' => 0,
                'trend' => [
                    'direction' => 'neutral',
                    'percentage' => 0.0,
                ],
            ]);
        }
    }

    /**
     * list out all the open deals with their deets
     * paginated and sorted by newest first
     * you can search through em too
     */
    public function openDealsList(Request $request): JsonResponse
    {
        try {
            $perPage = min((int) $request->input('per_page', 50), 100); // cap it at 100, don't wanna kill the server
            $page = max((int) $request->input('page', 1), 1);
            $search = $request->input('search', '');

            $query = Deal::query()
                ->with(['account:id,name,email'])
                ->open()
                ->select(['id', 'account_id', 'name', 'amount', 'stage', 'status', 'created_at', 'closed_at']);

            // if they're searching, let's filter it
            if (!empty($search)) {
                $searchTerm = trim($search);
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'LIKE', "%{$searchTerm}%")
                      ->orWhereHas('account', function ($accountQuery) use ($searchTerm) {
                          $accountQuery->where('name', 'LIKE', "%{$searchTerm}%")
                                       ->orWhere('email', 'LIKE', "%{$searchTerm}%");
                      });
                });
            }

            $deals = $query
                ->orderBy('created_at', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'data' => $deals->items(),
                'pagination' => [
                    'current_page' => $deals->currentPage(),
                    'last_page' => $deals->lastPage(),
                    'per_page' => $deals->perPage(),
                    'total' => $deals->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching open deals list', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'search' => $search ?? null,
            ]);

            return response()->json([
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 50,
                    'total' => 0,
                ],
            ], 500);
        }
    }

    /**
     * count up all the open deals
     * quick query with indexes so it's fast
     * shows trend vs 30 days ago
     */
    public function openDeals(): JsonResponse
    {
        try {
            $data = $this->cacheService->remember('open_deals', function () {
                // how many deals are open right now?
                $currentCount = Deal::query()
                    ->open() // just the open ones, not deleted
                    ->count();

                // now let's see how many old deals are still kicking around
                // comparing current vs deals that were created more than 30 days ago and still open
                $thirtyDaysAgo = now()->subDays(30);
                
                $oldOpenDeals = Deal::query()
                    ->open()
                    ->where('created_at', '<', $thirtyDaysAgo)
                    ->count();

                // figure out the trend
                $trend = null;
                if ($oldOpenDeals > 0) {
                    $percentageChange = (($currentCount - $oldOpenDeals) / $oldOpenDeals) * 100;
                    $trend = [
                        'direction' => $percentageChange >= 0 ? 'up' : 'down',
                        'percentage' => round(abs($percentageChange), 1),
                    ];
                } elseif ($currentCount > 0 && $oldOpenDeals === 0) {
                    // all new deals, that's growth
                    $trend = [
                        'direction' => 'up',
                        'percentage' => 100.0,
                    ];
                } else {
                    // nothing to compare
                    $trend = [
                        'direction' => 'neutral',
                        'percentage' => 0.0,
                    ];
                }

                return [
                    'label' => 'Open Deals',
                    'value' => $currentCount,
                    'trend' => $trend,
                ];
            });

            return response()->json($data);
        } catch (\Exception $e) {
            Log::error('Error fetching open deals', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'label' => 'Open Deals',
                'value' => 0,
                'trend' => [
                    'direction' => 'neutral',
                    'percentage' => 0.0,
                ],
            ]);
        }
    }

    /**
     * count up active accounts
     * fast query with good indexes
     * shows trend comparing now vs accounts that were active 30-60 days ago
     */
    public function activeAccounts(): JsonResponse
    {
        try {
            $data = $this->cacheService->remember('active_accounts', function () {
                // accounts that were active in the last 30 days
                $currentCount = Account::query()
                    ->active() // the scope handles the filtering
                    ->count();

                // now look back at accounts that were active 30-60 days ago
                $sixtyDaysAgo = now()->subDays(60);
                $thirtyDaysAgo = now()->subDays(30);
                
                $previousCount = Account::query()
                    ->where('status', 'active')
                    ->whereNull('deleted_at')
                    ->whereNotNull('last_active_at')
                    ->whereBetween('last_active_at', [$sixtyDaysAgo, $thirtyDaysAgo])
                    ->count();

                // trend time
                $trend = null;
                if ($previousCount > 0) {
                    $percentageChange = (($currentCount - $previousCount) / $previousCount) * 100;
                    $trend = [
                        'direction' => $percentageChange >= 0 ? 'up' : 'down',
                        'percentage' => round(abs($percentageChange), 1),
                    ];
                } elseif ($currentCount > 0 && $previousCount === 0) {
                    // all new accounts, that's solid growth
                    $trend = [
                        'direction' => 'up',
                        'percentage' => 100.0,
                    ];
                } else {
                    // nada to compare
                    $trend = [
                        'direction' => 'neutral',
                        'percentage' => 0.0,
                    ];
                }

                return [
                    'label' => 'Active Accounts',
                    'value' => $currentCount,
                    'trend' => $trend,
                ];
            });

            return response()->json($data);
        } catch (\Exception $e) {
            Log::error('Error fetching active accounts', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'label' => 'Active Accounts',
                'value' => 0,
                'trend' => [
                    'direction' => 'neutral',
                    'percentage' => 0.0,
                ],
            ]);
        }
    }

    /**
     * list out all active accounts with their info
     * paginated, sorted by most recently active
     * can search by name or email if you want
     */
    public function activeAccountsList(Request $request): JsonResponse
    {
        try {
            $perPage = min((int) $request->input('per_page', 50), 100); // max 100, keep it reasonable
            $page = max((int) $request->input('page', 1), 1);
            $search = $request->input('search', '');

            $query = Account::query()
                ->active()
                ->select(['id', 'name', 'email', 'status', 'last_active_at']);

            // search through names and emails if they provided a term
            if (!empty($search)) {
                $searchTerm = trim($search);
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'LIKE', "%{$searchTerm}%")
                      ->orWhere('email', 'LIKE', "%{$searchTerm}%");
                });
            }

            $accounts = $query
                ->orderBy('last_active_at', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'data' => $accounts->items(),
                'pagination' => [
                    'current_page' => $accounts->currentPage(),
                    'last_page' => $accounts->lastPage(),
                    'per_page' => $accounts->perPage(),
                    'total' => $accounts->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching active accounts list', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'search' => $search ?? null,
            ]);

            return response()->json([
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 50,
                    'total' => 0,
                ],
            ], 500);
        }
    }

    /**
     * get a list of all sales records for a date range
     * paginated with account and deal info attached
     * can filter by dates, search, pagination, all that good stuff
     */
    public function dailySalesList(Request $request): JsonResponse
    {
        try {
            $perPage = min((int) $request->input('per_page', 50), 100); // 100 max, don't go crazy
            $page = max((int) $request->input('page', 1), 1);
            $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
            $endDate = $request->input('end_date', now()->toDateString());
            $search = $request->input('search', '');

            // make sure the dates are actually dates
            if (!strtotime($startDate) || !strtotime($endDate)) {
                return response()->json([
                    'error' => 'Invalid date format. Use YYYY-MM-DD',
                ], 400);
            }

            $query = SalesData::query()
                ->with(['account:id,name,email', 'deal:id,name'])
                ->select(['id', 'sale_date', 'account_id', 'deal_id', 'amount', 'currency', 'product_category'])
                ->whereBetween('sale_date', [$startDate, $endDate]);

            // search through accounts and deals if they want
            if (!empty($search)) {
                $searchTerm = trim($search);
                $query->where(function ($q) use ($searchTerm) {
                    $q->whereHas('account', function ($accountQuery) use ($searchTerm) {
                        $accountQuery->where('name', 'LIKE', "%{$searchTerm}%")
                                     ->orWhere('email', 'LIKE', "%{$searchTerm}%");
                    })->orWhereHas('deal', function ($dealQuery) use ($searchTerm) {
                        $dealQuery->where('name', 'LIKE', "%{$searchTerm}%");
                    });
                });
            }

            $sales = $query
                ->orderBy('sale_date', 'desc')
                ->orderBy('amount', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'data' => $sales->items(),
                'pagination' => [
                    'current_page' => $sales->currentPage(),
                    'last_page' => $sales->lastPage(),
                    'per_page' => $sales->perPage(),
                    'total' => $sales->total(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching daily sales list', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'start_date' => $startDate ?? null,
                'end_date' => $endDate ?? null,
                'search' => $search ?? null,
            ]);

            return response()->json([
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 50,
                    'total' => 0,
                ],
            ], 500);
        }
    }

    /**
     * get daily sales data for whatever date range you want
     * defaults to last 30 days if you don't specify
     */
    public function dailySales(Request $request): JsonResponse
    {
        try {
            // grab dates from request or just use last 30 days
            $startDate = $request->input('start_date', now()->subDays(30)->toDateString());
            $endDate = $request->input('end_date', now()->toDateString());

            // dates gotta be valid, you know?
            if (!strtotime($startDate) || !strtotime($endDate)) {
                return response()->json([
                    'error' => 'Invalid date format. Use YYYY-MM-DD',
                ], 400);
            }

            // build cache key with the date range so different ranges cache separately
            $cacheParams = [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ];

            $data = $this->cacheService->remember('daily_sales', function () use ($startDate, $endDate) {
                // group by date and sum up all the amounts, nice and fast with indexes
                $dailySales = SalesData::query()
                    ->select([
                        'sale_date',
                        DB::raw('SUM(amount) as total_amount'),
                    ])
                    ->whereBetween('sale_date', [$startDate, $endDate])
                    ->groupBy('sale_date')
                    ->orderBy('sale_date', 'asc')
                    ->pluck('total_amount', 'sale_date')
                    ->map(fn ($amount) => (float) $amount)
                    ->toArray();

                // fill in any missing dates with zeros so the chart looks complete
                $filledData = $this->fillMissingDates($dailySales, $startDate, $endDate);

                return [
                    'label' => sprintf('Daily Sales (%s to %s)', $startDate, $endDate),
                    'values' => $filledData,
                ];
            }, $cacheParams);

            return response()->json($data);
        } catch (\Exception $e) {
            Log::error('Error fetching daily sales', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'start_date' => $startDate ?? null,
                'end_date' => $endDate ?? null,
            ]);

            return response()->json([
                'label' => 'Daily Sales (last 30 days)',
                'values' => [],
            ]);
        }
    }

    /**
     * fill in any missing dates with zeros
     * makes the chart look complete instead of having gaps
     */
    private function fillMissingDates(array $data, string $startDate, string $endDate): array
    {
        $filled = [];
        $current = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        while ($current->lte($end)) {
            $dateKey = $current->toDateString();
            $filled[$dateKey] = $data[$dateKey] ?? 0.0;
            $current->addDay();
        }

        return $filled;
    }

    /**
     * clear out the cache for a specific metric
     * handy when you need to force a refresh
     */
    public function invalidateCache(string $metricType): JsonResponse
    {
        try {
            $this->cacheService->forget($metricType);

            return response()->json([
                'message' => "Cache invalidated for metric: {$metricType}",
                'success' => true,
            ]);
        } catch (\Exception $e) {
            Log::error('Error invalidating cache', [
                'metric_type' => $metricType,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Failed to invalidate cache',
                'success' => false,
            ], 500);
        }
    }

    /**
     * grab some cache stats for debugging
     * see what's cached and if redis is working
     */
    public function cacheStats(): JsonResponse
    {
        try {
            $stats = $this->cacheService->getStats();

            return response()->json([
                'redis_available' => $this->cacheService->isRedisAvailable(),
                'cache_stats' => $stats,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to get cache stats',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
