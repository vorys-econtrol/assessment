<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MetricsController;

Route::prefix('metrics')->group(function () {
    // Main metric endpoints
    Route::get('monthly-sales', [MetricsController::class, 'monthlySales']);
    Route::get('open-deals', [MetricsController::class, 'openDeals']);
    Route::get('active-accounts', [MetricsController::class, 'activeAccounts']);
    Route::get('active-accounts/list', [MetricsController::class, 'activeAccountsList']);
    Route::get('daily-sales', [MetricsController::class, 'dailySales']);
    Route::get('daily-sales/list', [MetricsController::class, 'dailySalesList']);
    Route::get('open-deals/list', [MetricsController::class, 'openDealsList']);

    // Cache management endpoints (for admin/debugging)
    Route::get('cache/stats', [MetricsController::class, 'cacheStats']);
    Route::post('cache/invalidate/{metricType}', [MetricsController::class, 'invalidateCache']);
});
