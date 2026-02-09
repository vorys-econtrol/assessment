<?php

use Illuminate\Testing\Fluent\AssertableJson;

describe('MetricsController', function () {
    describe('monthlySales', function () {
        it('returns monthly sales metric with label and value', function () {
            $response = $this->get('/api/metrics/monthly-sales');

            $response->assertStatus(200);
            $response->assertJson(function (AssertableJson $json) {
                $json->has('label')
                    ->has('value')
                    ->where('label', 'Monthly Sales')
                    ->whereType('value', 'integer');
            });
        });

        it('returns JSON response', function () {
            $response = $this->get('/api/metrics/monthly-sales');

            $response->assertHeader('content-type', 'application/json');
        });
    });

    describe('openDeals', function () {
        it('returns open deals metric', function () {
            $response = $this->get('/api/metrics/open-deals');

            $response->assertStatus(200);
            $response->assertJson(function (AssertableJson $json) {
                $json->has('label')
                    ->has('value')
                    ->where('label', 'Open Deals')
                    ->whereType('value', 'integer');
            });
        });
    });

    describe('activeAccounts', function () {
        it('returns active accounts metric', function () {
            $response = $this->get('/api/metrics/active-accounts');

            $response->assertStatus(200);
            $response->assertJson(function (AssertableJson $json) {
                $json->has('label')
                    ->has('value')
                    ->where('label', 'Active Accounts')
                    ->whereType('value', 'integer');
            });
        });
    });

    describe('dailySales', function () {
        it('returns daily sales with preset days parameter', function () {
            $response = $this->get('/api/metrics/daily-sales?days=7');

            $response->assertStatus(200);
            $response->assertJson(function (AssertableJson $json) {
                $json->has('label')
                    ->has('values')
                    ->whereType('values', 'array');
            });
            
            $label = $response->json('label');
            expect($label)->toContain('Daily Sales');
            expect($label)->toContain('days');
        });

        it('returns 30 days by default when no days parameter provided', function () {
            $response = $this->get('/api/metrics/daily-sales');

            $response->assertStatus(200);
            $label = $response->json('label');
            
            expect($label)->toContain('Daily Sales');
            expect($label)->toContain('days');
            
            $values = $response->json('values');
            expect(is_array($values))->toBeTrue();
            expect(count($values))->toBeGreaterThan(0);
        });

        it('validates days parameter is between 1 and 365', function () {
            $response = $this->get('/api/metrics/daily-sales?days=1000');

            $response->assertStatus(200);
            $label = $response->json('label');
            expect($label)->toContain('Daily Sales');
            
            $values = $response->json('values');
            expect(count($values))->toBeLessThanOrEqual(366); // 365 days + today
        });

        it('handles minimum days parameter correctly', function () {
            $response = $this->get('/api/metrics/daily-sales?days=1');

            $response->assertStatus(200);
            $label = $response->json('label');
            expect($label)->toContain('Daily Sales');
            
            $values = $response->json('values');
            expect(count($values))->toBeGreaterThanOrEqual(1);
            expect(count($values))->toBeLessThanOrEqual(3);
        });

        it('returns daily sales with custom date range', function () {
            $startDate = now()->subDays(10)->toDateString();
            $endDate = now()->toDateString();

            $response = $this->get("/api/metrics/daily-sales?start_date=$startDate&end_date=$endDate");

            $response->assertStatus(200);
            $response->assertJson(function (AssertableJson $json) {
                $json->has('label')
                    ->has('values')
                    ->whereType('values', 'array');
            });
        });

        it('returns correct number of data points for date range', function () {
            $startDate = now()->subDays(6)->toDateString();
            $endDate = now()->toDateString();

            $response = $this->get("/api/metrics/daily-sales?start_date=$startDate&end_date=$endDate");

            $data = $response->json('values');
            expect(count($data))->toBe(7);
        });

        it('returns values as numeric data in correct format', function () {
            $response = $this->get('/api/metrics/daily-sales?days=3');

            $values = $response->json('values');
            expect(is_array($values))->toBeTrue();
            
            foreach ($values as $date => $value) {
                expect($date)->toMatch('/^\d{4}-\d{2}-\d{2}$/'); // YYYY-MM-DD format
                expect($value)->toBeInt();
                expect($value)->toBeGreaterThanOrEqual(4000);
                expect($value)->toBeLessThanOrEqual(15000);
            }
        });

        it('prefers custom dates over days parameter', function () {
            $startDate = now()->subDays(5)->toDateString();
            $endDate = now()->toDateString();

            $response = $this->get("/api/metrics/daily-sales?days=30&start_date=$startDate&end_date=$endDate");

            $data = $response->json('values');
            expect(count($data))->toBe(6);
        });
    });
});
