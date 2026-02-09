# Sales Insight Dashboard Tests

This directory contains comprehensive test coverage for the Sales Insight Dashboard, including backend API tests and frontend component tests.

## Test Files

### Backend Tests (PHP/Pest)
- `tests/Feature/MetricsControllerTest.php` - API endpoint tests for metric retrieval

### Frontend Tests (Vue/Vitest)
- `tests/Unit/DashboardTest.js` - Dashboard page component tests
- `tests/Unit/StatCardTest.js` - Individual metric card component tests
- `tests/Unit/SalesChartTest.js` - Sales chart component tests

## Running Tests

### Backend Tests (PHP)

Run all feature tests:
```bash
php artisan test
```

Run only metrics controller tests:
```bash
php artisan test tests/Feature/MetricsControllerTest.php
```

Run tests with verbose output:
```bash
php artisan test --verbose
```

### Frontend Tests (JavaScript)

To run Vue component tests, first install Vitest and required dependencies:

```bash
npm install -D vitest @vue/test-utils jsdom
```

Then run tests:
```bash
npm run test:unit
```

(Note: Add `"test:unit": "vitest"` to your `package.json` scripts if not present)

## Test Coverage

### MetricsController Tests
- ✅ Monthly Sales endpoint returns correct format
- ✅ Open Deals endpoint returns correct format
- ✅ Active Accounts endpoint returns correct format
- ✅ Daily Sales with preset days (7, 14, 30, 60, 90, 180, 365)
- ✅ Daily Sales with custom date range
- ✅ Days parameter validation (1-365)
- ✅ Date format validation (YYYY-MM-DD)
- ✅ Custom dates take precedence over days parameter
- ✅ Correct data point counts for date ranges

### Dashboard Component Tests
- ✅ Component rendering and layout
- ✅ Metric cards display
- ✅ Date range selection (preset vs custom)
- ✅ Toggle button behavior
- ✅ Error handling and display
- ✅ Data binding and prop passing
- ✅ Loading states

### StatCard Component Tests
- ✅ Label and value display
- ✅ Number formatting with commas
- ✅ Loading skeleton animation
- ✅ CSS class application
- ✅ String and numeric value handling

### SalesChart Component Tests
- ✅ Chart rendering
- ✅ Date label formatting
- ✅ Data point extraction
- ✅ Loading state handling
- ✅ Empty data handling
- ✅ Single and multiple data points

## Test Examples

### Backend Test Example
```php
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
```

### Frontend Test Example
```javascript
it('toggles useCustomDates on button click', async () => {
    const wrapper = mount(Dashboard);
    expect(wrapper.vm.useCustomDates).toBe(false);

    const toggleBtn = wrapper.find('.dashboard-toggle-btn');
    await toggleBtn.trigger('click');

    expect(wrapper.vm.useCustomDates).toBe(true);
});
```

## Continuous Integration

To integrate these tests with CI/CD:

```bash
# Run all tests
php artisan test && npm run test:unit

# Run with coverage reports
php artisan test --coverage
npm run test:unit -- --coverage
```

## Future Test Enhancements

- [ ] Integration tests for full dashboard workflow
- [ ] E2E tests with Playwright or Cypress
- [ ] Performance benchmarks for large datasets
- [ ] Accessibility tests (a11y)
- [ ] Visual regression tests

## Contributing

When adding new features to the dashboard, please add corresponding tests:
1. Add backend tests for new API endpoints
2. Add component tests for new Vue components
3. Update integration tests if interactions change
4. Run full test suite before committing
