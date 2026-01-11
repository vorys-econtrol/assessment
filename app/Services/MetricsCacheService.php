<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

/** 
 * Mainly inspired off main laravel redis examples out there in stack overflow and laravel docs. 
 */
class MetricsCacheService
{
    // prefix for all our cache keys
    private const CACHE_PREFIX = 'metrics:';

    /**
     * tags for grouping cache so we can flush groups together
     */
    private const CACHE_TAGS = [
        'monthly_sales' => ['metrics', 'sales', 'monthly'],
        'daily_sales' => ['metrics', 'sales', 'daily'],
        'open_deals' => ['metrics', 'deals'],
        'active_accounts' => ['metrics', 'accounts'],
    ];

    /**
     * how long to cache each metric type (in seconds)
     */
    private const CACHE_TTL = [
        'monthly_sales' => 3600, // 1 hour
        'daily_sales' => 300,    // 5 minutes (changes more often)
        'open_deals' => 600,     // 10 minutes
        'active_accounts' => 1800, // 30 minutes
    ];

    /**
     * get from cache or run the callback and cache the result
     * pretty standard cache pattern
     */
    public function remember(string $metricType, callable $callback, array $cacheKeyParams = [])
    {
        $cacheKey = $this->buildCacheKey($metricType, $cacheKeyParams);
        $ttl = self::CACHE_TTL[$metricType] ?? 3600;

        // using redis, configured in .env
        return Cache::tags($this->getTags($metricType))
            ->remember($cacheKey, $ttl, $callback);
    }

    /**
     * clear out cache for a specific metric type
     */
    public function forget(string $metricType): bool
    {
        $tags = $this->getTags($metricType);
        return Cache::tags($tags)->flush();
    }

    /**
     * nuke all the metrics cache
     */
    public function forgetAll(): bool
    {
        return Cache::tags(['metrics'])->flush();
    }

    /**
     * build a cache key with the metric type and any extra params
     * hashes the params so we get unique keys for different date ranges, etc
     */
    private function buildCacheKey(string $metricType, array $params = []): string
    {
        $key = self::CACHE_PREFIX . $metricType;

        if (!empty($params)) {
            $key .= ':' . md5(serialize($params));
        }

        return $key;
    }

    /**
     * get the tags for a metric type
     * used for grouping cache entries together
     */
    private function getTags(string $metricType): array
    {
        return self::CACHE_TAGS[$metricType] ?? ['metrics'];
    }

    /**
     * check if redis is actually working
     * just pings it and sees if it responds
     */
    public function isRedisAvailable(): bool
    {
        try {
            Redis::ping();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * get some stats about what's cached
     * useful for debugging cache issues
     */
    public function getStats(): array
    {
        $stats = [];

        foreach (array_keys(self::CACHE_TAGS) as $metricType) {
            $cacheKey = $this->buildCacheKey($metricType);
            $stats[$metricType] = [
                'key' => $cacheKey,
                'exists' => Cache::has($cacheKey),
                'ttl' => self::CACHE_TTL[$metricType] ?? null,
            ];
        }

        return $stats;
    }
}
