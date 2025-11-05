<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class MetricsController extends Controller
{
    public function monthlySales(): JsonResponse
    {
        return response()->json([
            'label' => 'Monthly Sales',
            'value' => 387500, // You can customize this value
        ]);
    }

    public function openDeals(): JsonResponse
    {
        return response()->json([
            'label' => 'Open Deals',
            'value' => 67, // You can customize this value
        ]);
    }

    public function activeAccounts(): JsonResponse
    {
        return response()->json([
            'label' => 'Active Accounts',
            'value' => 1243, // You can customize this value
        ]);
    }

    public function dailySales(): JsonResponse
    {
        // Generate more realistic sales data with trends
        $values = [];
        $baseValue = 10000;
        $sub30Days = now()->subDays(30);

        for ($i = 0; $i < 30; $i++) {
            $date = $sub30Days->copy()->addDays($i);

            // Add some variation: weekends lower, weekdays higher
            $dayOfWeek = (int) $date->format('N'); // 1 (Monday) to 7 (Sunday)
            $weekendFactor = ($dayOfWeek >= 6) ? 0.6 : 1.0;

            // Add upward trend
            $trendFactor = 1 + ($i * 0.01);

            // Add some randomness
            $randomFactor = 1 + (rand(-20, 30) / 100);

            $value = (int) ($baseValue * $weekendFactor * $trendFactor * $randomFactor);

            $values[] = [$date->toDateString() => $value];
        }

        return response()->json([
            'label' => 'Daily Sales (last 30 days)',
            'values' => $values,
        ]);
    }
}
