<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class MetricsController extends Controller
{
    public function monthlySales(): JsonResponse
    {
        $startDate = request()->query('start_date');
        $endDate = request()->query('end_date');
        $days = request()->query('days');

        if ($startDate && $endDate) {
            $start = \Carbon\Carbon::createFromFormat('Y-m-d', $startDate)->startOfDay();
            $end = \Carbon\Carbon::createFromFormat('Y-m-d', $endDate)->endOfDay();
        } else {
            $daysValue = (int) ($days ?? 30);
            $daysValue = max(1, min(365, $daysValue));
            $start = now()->subDays($daysValue - 1)->startOfDay();
            $end = now()->endOfDay();
        }

        $totalSales = 0;
        for ($date = $start->clone(); $date->lte($end); $date->addDay()) {
            $totalSales += rand(4000, 15000);
        }

        return response()->json([
            'label' => 'Monthly Sales',
            'value' => $totalSales,
        ]);
    }

    public function openDeals(): JsonResponse
    {
        $startDate = request()->query('start_date');
        $endDate = request()->query('end_date');
        $days = request()->query('days');

        if ($startDate && $endDate) {
            $start = \Carbon\Carbon::createFromFormat('Y-m-d', $startDate)->startOfDay();
            $end = \Carbon\Carbon::createFromFormat('Y-m-d', $endDate)->endOfDay();
        } else {
            $daysValue = (int) ($days ?? 30);
            $daysValue = max(1, min(365, $daysValue));
            $start = now()->subDays($daysValue - 1)->startOfDay();
            $end = now()->endOfDay();
        }

        $dealCount = 0;
        for ($date = $start->clone(); $date->lte($end); $date->addDay()) {
            $dealCount += rand(2, 8);
        }

        return response()->json([
            'label' => 'Open Deals',
            'value' => $dealCount,
        ]);
    }

    public function activeAccounts(): JsonResponse
    {
        $startDate = request()->query('start_date');
        $endDate = request()->query('end_date');
        $days = request()->query('days');

        if ($startDate && $endDate) {
            $start = \Carbon\Carbon::createFromFormat('Y-m-d', $startDate)->startOfDay();
            $end = \Carbon\Carbon::createFromFormat('Y-m-d', $endDate)->endOfDay();
        } else {
            $daysValue = (int) ($days ?? 30);
            $daysValue = max(1, min(365, $daysValue));
            $start = now()->subDays($daysValue - 1)->startOfDay();
            $end = now()->endOfDay();
        }

        $accountCount = 0;
        for ($date = $start->clone(); $date->lte($end); $date->addDay()) {
            $accountCount += rand(5, 12);
        }

        return response()->json([
            'label' => 'Active Accounts',
            'value' => $accountCount,
        ]);
    }

    public function dailySales(): JsonResponse
    {
        $startDate = request()->query('start_date');
        $endDate = request()->query('end_date');
        $days = request()->query('days');

        if ($startDate && $endDate) {
            $start = \Carbon\Carbon::createFromFormat('Y-m-d', $startDate)->startOfDay();
            $end = \Carbon\Carbon::createFromFormat('Y-m-d', $endDate)->endOfDay();
            $isCustomRange = true;
        } else {
            $daysValue = (int) ($days ?? 30);
            $daysValue = max(1, min(365, $daysValue));
            $start = now()->subDays($daysValue - 1)->startOfDay();
            $end = now()->endOfDay();
            $isCustomRange = false;
        }

        $data = [];
        for ($date = $start->clone(); $date->lte($end); $date->addDay()) {
            $data[$date->toDateString()] = rand(4000, 15000);
        }

        if ($isCustomRange) {
            $dayCount = count($data);
        } else {
            $dayCount = $daysValue;
        }
        $label = "Daily Sales ($dayCount days)";

        return response()->json([
            'label' => $label,
            'values' => $data,
        ]);
    }
}
