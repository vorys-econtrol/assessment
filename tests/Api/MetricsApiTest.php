<?php

/**
 * Metrics API Tests
 *
 * These tests assume the database is already populated with data (e.g., via the seeder).
 * They do not create or modify test data, but instead test against existing data in the database.
 * This approach allows tests to run in local development environments where data already exists.
 *
 * Note: These tests work with existing database data and do not reset or modify the database.
 */

use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    // clear cache before each test to ensure fresh data
    Cache::flush();
});

// Monthly Sales Tests
/**
 * Test that monthly sales endpoint returns valid JSON structure.
 * Assumes database is populated with sales data.
 */
test('monthly sales endpoint returns valid json structure', function () {
    $response = $this->getJson('/api/metrics/monthly-sales');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'label',
            'value',
            'trend' => [
                'direction',
                'percentage',
            ],
        ]);

    // value should be numeric (can be 0 if no data, but should exist)
    expect($response->json('value'))->toBeNumeric();
});

/**
 * Test that monthly sales endpoint returns a numeric value (zero or positive).
 * Assumes database is populated with sales data.
 */
test('monthly sales endpoint returns numeric value', function () {
    $response = $this->getJson('/api/metrics/monthly-sales');

    $response->assertStatus(200);
    $value = $response->json('value');
    
    expect($value)->toBeNumeric();
    expect($value)->toBeGreaterThanOrEqual(0);
});

// Open Deals Tests
/**
 * Test that open deals endpoint returns valid JSON structure.
 * Assumes database is populated with deal data.
 */
test('open deals endpoint returns valid json structure', function () {
    $response = $this->getJson('/api/metrics/open-deals');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'label',
            'value',
            'trend' => [
                'direction',
                'percentage',
            ],
        ]);

    // value should be numeric (count of open deals)
    expect($response->json('value'))->toBeNumeric();
});

/**
 * Test that open deals endpoint returns a non-negative integer count.
 * Assumes database is populated with deal data.
 */
test('open deals endpoint returns non-negative count', function () {
    $response = $this->getJson('/api/metrics/open-deals');

    $response->assertStatus(200);
    $value = $response->json('value');
    
    expect($value)->toBeNumeric();
    expect($value)->toBeGreaterThanOrEqual(0);
    expect($value)->toBeInt();
});

// Active Accounts Tests
/**
 * Test that active accounts endpoint returns valid JSON structure.
 * Assumes database is populated with account data.
 */
test('active accounts endpoint returns valid json structure', function () {
    $response = $this->getJson('/api/metrics/active-accounts');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'label',
            'value',
            'trend' => [
                'direction',
                'percentage',
            ],
        ]);

    // value should be numeric (count of active accounts)
    expect($response->json('value'))->toBeNumeric();
});

/**
 * Test that active accounts endpoint returns a non-negative integer count.
 * Assumes database is populated with account data.
 */
test('active accounts endpoint returns non-negative count', function () {
    $response = $this->getJson('/api/metrics/active-accounts');

    $response->assertStatus(200);
    $value = $response->json('value');
    
    expect($value)->toBeNumeric();
    expect($value)->toBeGreaterThanOrEqual(0);
    expect($value)->toBeInt();
});

// Daily Sales Tests
/**
 * Test that daily sales endpoint returns valid JSON structure.
 * Assumes database is populated with sales data.
 */
test('daily sales endpoint returns valid json structure', function () {
    $startDate = now()->subDays(30)->format('Y-m-d');
    $endDate = now()->format('Y-m-d');

    $response = $this->getJson("/api/metrics/daily-sales?start_date={$startDate}&end_date={$endDate}");

    $response->assertStatus(200)
        ->assertJsonStructure([
            'label',
            'values',
        ]);

    // values should be an array
    expect($response->json('values'))->toBeArray();
});

/**
 * Test that daily sales endpoint accepts date range parameters.
 * Assumes database is populated with sales data.
 */
test('daily sales endpoint accepts date range parameters', function () {
    $startDate = now()->subDays(7)->format('Y-m-d');
    $endDate = now()->format('Y-m-d');

    $response = $this->getJson("/api/metrics/daily-sales?start_date={$startDate}&end_date={$endDate}");

    $response->assertStatus(200);
    expect($response->json('values'))->toBeArray();
});

// Active Accounts List Tests
/**
 * Test that active accounts list endpoint returns paginated results with valid structure.
 * Assumes database is populated with account data.
 */
test('active accounts list endpoint returns paginated results', function () {
    $response = $this->getJson('/api/metrics/active-accounts/list');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data',
            'pagination' => [
                'current_page',
                'last_page',
                'per_page',
                'total',
            ],
        ]);

    // data should be an array
    expect($response->json('data'))->toBeArray();
});

/**
 * Test that active accounts list endpoint supports search parameter.
 * Assumes database is populated with account data.
 */
test('active accounts list endpoint supports search parameter', function () {
    $response = $this->getJson('/api/metrics/active-accounts/list?search=test');

    $response->assertStatus(200);
    expect($response->json('data'))->toBeArray();
    
    // pagination should always be present
    expect($response->json('pagination'))->toBeArray();
    expect($response->json('pagination.current_page'))->toBeInt();
    expect($response->json('pagination.total'))->toBeInt();
});

// Open Deals List Tests
/**
 * Test that open deals list endpoint returns paginated results with valid structure.
 * Assumes database is populated with deal data.
 */
test('open deals list endpoint returns paginated results', function () {
    $response = $this->getJson('/api/metrics/open-deals/list');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data',
            'pagination' => [
                'current_page',
                'last_page',
                'per_page',
                'total',
            ],
        ]);

    // data should be an array
    expect($response->json('data'))->toBeArray();
});

/**
 * Test that open deals list endpoint supports search parameter.
 * Assumes database is populated with deal data.
 */
test('open deals list endpoint supports search parameter', function () {
    $response = $this->getJson('/api/metrics/open-deals/list?search=deal');

    $response->assertStatus(200);
    expect($response->json('data'))->toBeArray();
    
    // pagination should always be present
    expect($response->json('pagination'))->toBeArray();
    expect($response->json('pagination.current_page'))->toBeInt();
    expect($response->json('pagination.total'))->toBeInt();
});

// Daily Sales List Tests
/**
 * Test that daily sales list endpoint returns paginated results with valid structure.
 * Assumes database is populated with sales data.
 */
test('daily sales list endpoint returns paginated results', function () {
    $startDate = now()->subDays(30)->format('Y-m-d');
    $endDate = now()->format('Y-m-d');

    $response = $this->getJson("/api/metrics/daily-sales/list?start_date={$startDate}&end_date={$endDate}");

    $response->assertStatus(200)
        ->assertJsonStructure([
            'data',
            'pagination' => [
                'current_page',
                'last_page',
                'per_page',
                'total',
            ],
        ]);

    // data should be an array
    expect($response->json('data'))->toBeArray();
});

/**
 * Test that daily sales list endpoint supports search parameter.
 * Assumes database is populated with sales data.
 */
test('daily sales list endpoint supports search parameter', function () {
    $startDate = now()->subDays(30)->format('Y-m-d');
    $endDate = now()->format('Y-m-d');

    $response = $this->getJson("/api/metrics/daily-sales/list?start_date={$startDate}&end_date={$endDate}&search=test");

    $response->assertStatus(200);
    expect($response->json('data'))->toBeArray();
    
    // pagination should always be present
    expect($response->json('pagination'))->toBeArray();
    expect($response->json('pagination.current_page'))->toBeInt();
    expect($response->json('pagination.total'))->toBeInt();
});

// Cache Stats Tests
/**
 * Test that cache stats endpoint returns valid JSON structure.
 * Does not require existing data, tests cache functionality.
 */
test('cache stats endpoint returns valid json structure', function () {
    $response = $this->getJson('/api/metrics/cache/stats');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'redis_available',
            'cache_stats',
        ]);

    // redis_available should be boolean
    expect($response->json('redis_available'))->toBeBool();
    // cache_stats should be an array
    expect($response->json('cache_stats'))->toBeArray();
});

/**
 * Test that cache stats endpoint returns cache statistics.
 * Does not require existing data, tests cache functionality.
 */
test('cache stats endpoint returns cache statistics', function () {
    $response = $this->getJson('/api/metrics/cache/stats');

    $response->assertStatus(200);
    expect($response->json('cache_stats'))->toBeArray();
});

// Cache Invalidate Tests
/**
 * Test that cache invalidate endpoint returns success response.
 * Does not require existing data, tests cache functionality.
 */
test('cache invalidate endpoint returns success response', function () {
    $response = $this->withoutMiddleware()
        ->postJson('/api/metrics/cache/invalidate/monthly_sales');

    $response->assertStatus(200)
        ->assertJsonStructure([
            'message',
            'success',
        ]);

    expect($response->json('success'))->toBeBool();
});

/**
 * Test that cache invalidate endpoint handles invalid metric type gracefully.
 * Does not require existing data, tests cache functionality.
 */
test('cache invalidate endpoint handles invalid metric type gracefully', function () {
    $response = $this->withoutMiddleware()
        ->postJson('/api/metrics/cache/invalidate/invalid_metric');

    $response->assertStatus(200);
    expect($response->json('success'))->toBeTrue();
});
