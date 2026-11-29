<?php

namespace App\Traits;

use App\Http\Controllers\SeoController;
use App\Services\CategoryTreeService;
use Illuminate\Support\Facades\Cache;

trait ClearsDashboardCache
{
    /**
     * Invalidate dashboard aggregate caches.
     *
     * Analytics results are cached separately in AnalyticsController (5 min
     * TTL) and intentionally NOT cleared here: they are computed from
     * click_logs, a high-write table, and accepting a short staleness window
     * is preferable to scanning/clearing many parameterised cache keys on
     * every site/category mutation.
     */
    protected function clearDashboardCache(): void
    {
        Cache::forget('dashboard:counts');
        Cache::forget('dashboard:recent');
        Cache::forget('dashboard:top');
        // 分类树（游客/登录/VIP 三变体）+ 兼容旧 key
        foreach (CategoryTreeService::TREE_CACHE_KEYS as $key) {
            Cache::forget($key);
        }
        Cache::forget(CategoryTreeService::TREE_CACHE_KEY);
        // sitemap.xml lastmod/values change with content
        Cache::forget(SeoController::SITEMAP_CACHE_KEY);
    }
}
