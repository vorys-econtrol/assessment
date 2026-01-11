<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Deal;
use App\Models\SalesData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SalesDataSeeder extends Seeder
{
    /**
     * Seed the application's database with 10 years of realistic sales data.
     */
    public function run(): void
    {
        $this->command->info('Starting Sales Data Seeder...');
        $this->command->info('Generating 10 years of realistic sales data...');
        
        // Start transaction for better performance
        DB::beginTransaction();
        
        try {
            // Step 1: Create Accounts (~400-500 accounts to support ~318 active)
            $this->command->info('Creating accounts...');
            $accounts = $this->createAccounts(450);
            $this->command->info("Created {$accounts->count()} accounts");
            
            // Step 2: Create Deals (~100-150 deals to support ~42 open)
            $this->command->info('Creating deals...');
            $deals = $this->createDeals($accounts, 120);
            $this->command->info("Created {$deals->count()} deals");
            
            // Step 3: Create 10 years of daily sales data (3,650 days)
            $this->command->info('Creating 10 years of daily sales data...');
            $salesCount = $this->createSalesData($accounts, $deals, 3650);
            $this->command->info("Created {$salesCount} sales records");
            
            DB::commit();
            
            $this->command->info('');
            $this->command->info('Seeding completed successfully!');
            $this->command->info('Summary:');
            $this->command->info("   - Accounts: {$accounts->count()}");
            $this->command->info("   - Deals: {$deals->count()}");
            $this->command->info("   - Sales Records: {$salesCount}");
            $this->command->info('   - Time Period: 10 years (3,650 days)');
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('Error during seeding: ' . $e->getMessage());
            $this->command->error($e->getTraceAsString());
            throw $e;
        }
    }

    /**
     * Create accounts with realistic data.
     *
     * @param int $count Number of accounts to create
     * @return \Illuminate\Support\Collection<int, Account>
     */
    private function createAccounts(int $count): \Illuminate\Support\Collection
    {
        $faker = \Faker\Factory::create();
        $accounts = collect();
        
        // Business names for realism
        $businessTypes = [
            'Technologies', 'Solutions', 'Industries', 'Systems', 'Services',
            'Group', 'Partners', 'Enterprises', 'Consulting', 'Digital',
            'Global', 'Regional', 'National', 'International', 'Premier',
        ];
        
        for ($i = 0; $i < $count; $i++) {
            $name = $faker->company() . ' ' . $faker->randomElement($businessTypes);
            
            // Status distribution: ~70% active, ~20% inactive, ~10% suspended
            $statusRand = rand(1, 100);
            if ($statusRand <= 70) {
                $status = 'active';
                // Active accounts: last_active_at within last 30 days (~80% of active) = ~56% of total = ~252 accounts
                // Some active accounts older than 30 days (~20% of active) = ~14% of total = ~63 accounts
                if (rand(1, 100) <= 80) {
                    $lastActiveAt = $faker->dateTimeBetween('-30 days', 'now');
                } else {
                    $lastActiveAt = $faker->dateTimeBetween('-90 days', '-31 days');
                }
            } elseif ($statusRand <= 90) {
                $status = 'inactive';
                $lastActiveAt = $faker->dateTimeBetween('-180 days', '-90 days');
            } else {
                $status = 'suspended';
                $lastActiveAt = $faker->dateTimeBetween('-365 days', '-180 days');
            }
            
            // Some accounts created in the past to simulate historical data
            $createdAt = $faker->dateTimeBetween('-10 years', 'now');
            $deletedAt = null;
            if (rand(1, 10) <= 2) { // 20% deleted
                $deletedAt = $faker->dateTimeBetween($createdAt, 'now');
            }
            
            $account = Account::create([
                'name' => $name,
                'email' => $faker->unique()->companyEmail(),
                'status' => $status,
                'last_active_at' => $lastActiveAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
                'deleted_at' => $deletedAt,
            ]);
            
            $accounts->push($account);
            
            // Progress indicator
            if (($i + 1) % 100 === 0) {
                $this->command->info("   ... {$accounts->count()} accounts created");
            }
        }
        
        return $accounts;
    }

    /**
     * Create deals with realistic data.
     *
     * @param \Illuminate\Support\Collection<int, Account> $accounts
     * @param int $count Number of deals to create
     * @return \Illuminate\Support\Collection<int, Deal>
     */
    private function createDeals(
        \Illuminate\Support\Collection $accounts,
        int $count
    ): \Illuminate\Support\Collection {
        $faker = \Faker\Factory::create();
        $deals = collect();
        $now = now();
        
        $stages = ['prospecting', 'negotiation', 'closed_won', 'closed_lost'];
        
        // Target: ~42 open deals (35% of 120 total)
        // Distribution: ~35% open, ~40% closed_won, ~20% closed_lost, ~5% deleted
        $openTarget = (int) ($count * 0.35); // ~42
        $closedWonTarget = (int) ($count * 0.40); // ~48
        $closedLostTarget = (int) ($count * 0.20); // ~24
        $deletedTarget = $count - $openTarget - $closedWonTarget - $closedLostTarget; // ~6
        
        $openCount = 0;
        $closedWonCount = 0;
        $closedLostCount = 0;
        $deletedCount = 0;
        
        for ($i = 0; $i < $count; $i++) {
            $account = $accounts->random();
            
            // Deal name for realism
            $dealName = $faker->randomElement([
                'Annual Contract',
                'Quarterly Services',
                'Implementation Project',
                'Support Agreement',
                'Custom Development',
                'Integration Services',
                'Training Program',
                'Maintenance Contract',
            ]) . ' - ' . $account->name;
            
            // Amount: realistic deal sizes (5k-500k, with most between 10k-100k)
            $amountRand = rand(1, 100);
            if ($amountRand <= 60) {
                $amount = $faker->randomFloat(2, 10000, 50000); // 60% small deals
            } elseif ($amountRand <= 85) {
                $amount = $faker->randomFloat(2, 50000, 100000); // 25% medium deals
            } else {
                $amount = $faker->randomFloat(2, 100000, 500000); // 15% large deals
            }
            
            // Determine deal status based on targets
            if ($openCount < $openTarget) {
                $status = 'open';
                $stage = rand(1, 100) <= 60 ? 'prospecting' : 'negotiation';
                $closedAt = null;
                $deletedAt = null;
                $openCount++;
            } elseif ($closedWonCount < $closedWonTarget) {
                $status = 'closed';
                $stage = 'closed_won';
                $closedAt = $faker->dateTimeBetween('-2 years', '-1 day');
                $deletedAt = null;
                $closedWonCount++;
            } elseif ($closedLostCount < $closedLostTarget) {
                $status = 'closed';
                $stage = 'closed_lost';
                $closedAt = $faker->dateTimeBetween('-2 years', '-1 day');
                $deletedAt = null;
                $closedLostCount++;
            } else {
                $status = 'open';
                $stage = 'prospecting';
                $closedAt = null;
                $deletedAt = $faker->dateTimeBetween('-1 year', 'now');
                $deletedCount++;
            }
            
            $createdAt = $faker->dateTimeBetween('-3 years', 'now');
            
            $deal = Deal::create([
                'account_id' => $account->id,
                'name' => $dealName,
                'amount' => $amount,
                'stage' => $stage,
                'status' => $status,
                'closed_at' => $closedAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
                'deleted_at' => $deletedAt,
            ]);
            
            $deals->push($deal);
        }
        
        return $deals;
    }

    /**
     * Create 10 years of daily sales data with realistic patterns.
     *
     * @param \Illuminate\Support\Collection<int, Account> $accounts
     * @param \Illuminate\Support\Collection<int, Deal> $deals
     * @param int $days Number of days to generate (3650 for 10 years)
     * @return int Total sales records created
     */
    private function createSalesData(
        \Illuminate\Support\Collection $accounts,
        \Illuminate\Support\Collection $deals,
        int $days
    ): int {
        $faker = \Faker\Factory::create();
        $startDate = Carbon::now()->subYears(10)->startOfDay();
        $salesCount = 0;
        
        // Target monthly sales: ~$125,000
        // Daily average: $125,000 / 30 = ~$4,166 per day
        // But we want variation: 4,000-15,000 range (original controller values)
        // Average should be around $9,500 to account for some days having multiple sales
        
        // Categories for product diversity
        $categories = [
            'Software License',
            'Consulting Services',
            'Support & Maintenance',
            'Implementation',
            'Training',
            'Integration',
            'Custom Development',
        ];
        
        // Generate sales for each day
        $currentDate = $startDate->copy();
        $batchData = [];
        $batchSize = 500; // Batch insert for performance
        $totalDays = now()->diffInDays($startDate);
        
        while ($currentDate->lte(now())) {
            $date = $currentDate->copy();
            
            // Calculate daily sales target with realistic patterns
            $dailyTarget = $this->calculateDailySalesTarget($date, $startDate, $totalDays);
            
            // Generate 1-5 sales per day (realistic: some days have multiple sales, some have none)
            $salesPerDay = $this->getSalesCountForDay($date);
            
            // Distribute daily target across sales
            $remainingTarget = $dailyTarget;
            
            for ($i = 0; $i < $salesPerDay; $i++) {
                // Last sale gets remaining amount
                if ($i === $salesPerDay - 1) {
                    $amount = max(1000, $remainingTarget);
                } else {
                    // Each sale is 20-60% of remaining target
                    $percentage = rand(20, 60) / 100;
                    $amount = max(1000, $remainingTarget * $percentage);
                    $remainingTarget -= $amount;
                }
                
                // Add some realistic variation (±20%)
                $variation = rand(80, 120) / 100;
                $amount = round($amount * $variation, 2);
                
                // Clamp to realistic range (1k-50k per sale)
                $amount = max(1000, min(50000, $amount));
                
                // Select random account and deal (some sales have deals, some don't)
                $activeAccounts = $accounts->where('status', 'active');
                if ($activeAccounts->isEmpty()) {
                    $account = $accounts->random();
                } else {
                    $account = $activeAccounts->random();
                }
                
                $openDeals = $deals->where('status', 'open');
                $deal = (rand(1, 100) <= 40 && !$openDeals->isEmpty()) 
                    ? $openDeals->random() 
                    : null;
                
                $batchData[] = [
                    'sale_date' => $date->toDateString(),
                    'account_id' => $account->id,
                    'deal_id' => $deal?->id,
                    'amount' => $amount,
                    'currency' => 'USD',
                    'product_category' => $faker->randomElement($categories),
                    'created_at' => $date->toDateTimeString(),
                    'updated_at' => $date->toDateTimeString(),
                ];
                
                $salesCount++;
                
                // Batch insert for performance
                if (count($batchData) >= $batchSize) {
                    SalesData::insert($batchData);
                    $this->command->info("   ... {$salesCount} sales records created (up to {$date->format('Y-m-d')})");
                    $batchData = [];
                }
            }
            
            $currentDate->addDay();
        }
        
        // Insert remaining batch
        if (!empty($batchData)) {
            SalesData::insert($batchData);
        }
        
        return $salesCount;
    }

    /**
     * Calculate daily sales target with realistic business patterns.
     *
     * @param Carbon $date The date to calculate for
     * @param Carbon $startDate The start date for growth calculation
     * @param int $totalDays Total days in the period
     * @return float Daily sales target
     */
    private function calculateDailySalesTarget(Carbon $date, Carbon $startDate, int $totalDays): float
    {
        // Base daily target: ~$4,166 to achieve ~$125k monthly
        $baseTarget = 4166.67;
        
        // Seasonal patterns: Q4 highest (holiday season), Q1 lowest (post-holiday)
        $month = (int) $date->month;
        $seasonalMultiplier = match ($month) {
            1, 2 => 0.85,  // Jan-Feb: Lower
            3, 4 => 0.95,  // Mar-Apr: Building up
            5, 6, 7, 8 => 1.0,  // May-Aug: Normal
            9, 10 => 1.1,  // Sep-Oct: Building
            11, 12 => 1.2, // Nov-Dec: Peak season
            default => 1.0,
        };
        
        // Weekday pattern: Higher on weekdays, lower on weekends
        $dayOfWeek = (int) $date->dayOfWeek;
        $weekdayMultiplier = in_array($dayOfWeek, [0, 6]) ? 0.7 : 1.0; // Saturday=0, Sunday=6
        
        // Growth trend: Business grows over 10 years (1.5x from start to end)
        $daysSinceStart = $date->diffInDays($startDate);
        $growthMultiplier = 1.0 + (($daysSinceStart / max(1, $totalDays)) * 0.5); // 1.0 to 1.5 over 10 years
        
        // Random variation (±15%)
        $randomVariation = rand(85, 115) / 100;
        
        $target = $baseTarget * $seasonalMultiplier * $weekdayMultiplier * $growthMultiplier * $randomVariation;
        
        // Ensure target is within realistic bounds (2k-18k)
        return max(2000, min(18000, $target));
    }

    /**
     * Get number of sales for a given day (realistic: 1-5 sales per day).
     *
     * @param Carbon $date The date
     * @return int Number of sales (1-5)
     */
    private function getSalesCountForDay(Carbon $date): int
    {
        // Weekdays typically have more sales than weekends
        $dayOfWeek = (int) $date->dayOfWeek;
        $isWeekend = in_array($dayOfWeek, [0, 6]);
        
        if ($isWeekend) {
            // Weekend: 60% chance of 0 sales, 30% chance of 1, 10% chance of 2
            $rand = rand(1, 100);
            if ($rand <= 60) return 0;
            if ($rand <= 90) return 1;
            return 2;
        } else {
            // Weekday: Most days have 1-3 sales, occasionally 4-5
            $rand = rand(1, 100);
            if ($rand <= 20) return 1;      // 20% single sale
            if ($rand <= 60) return 2;      // 40% two sales
            if ($rand <= 85) return 3;      // 25% three sales
            if ($rand <= 95) return 4;      // 10% four sales
            return 5;                       // 5% five sales
        }
    }
}
