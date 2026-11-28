<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Site;
use Illuminate\Support\Facades\Cache;

class CategoryTreeService
{
    public const TREE_CACHE_KEY = 'categories:public_tree';

    /** 会员可见树（含 member_only 分类），独立缓存 */
    public const MEMBER_TREE_CACHE_KEY = 'categories:member_tree';

    protected const TREE_CACHE_TTL = 300;

    /**
     * Build the category tree with sites for the public frontend.
     *
     * Cached as a plain array: the database cache store disables object
     * unserialization (serializable_classes = false), so models/collections
     * would come back unusable. Cleared by ClearsDashboardCache on
     * category/site mutations.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPublicTree(): array
    {
        return $this->getTree(false);
    }

    /**
     * 按查看者身份构建分类树：
     *  - 游客（$isMember=false）：隐藏 member_only 分类及其站点
     *  - 会员（$isMember=true）：全部分类可见
     *
     * 两个变体各自缓存，避免登录/未登录互相污染。
     */
    public function getTree(bool $isMember): array
    {
        $key = $isMember ? self::MEMBER_TREE_CACHE_KEY : self::TREE_CACHE_KEY;

        return Cache::remember($key, self::TREE_CACHE_TTL, function () use ($isMember) {
            return $this->buildTree($isMember);
        });
    }

    protected function buildTree(bool $isMember): array
    {
        $categoryQuery = Category::active()->ordered();
        if (! $isMember) {
            $categoryQuery->where('member_only', false);
        }
        $allCategories = $categoryQuery->get()->keyBy('id');

        // 只取可见分类下的站点（member_only 分类整组对游客隐藏）
        $sitesByCategory = Site::active()
            ->public()
            ->whereIn('category_id', $allCategories->keys())
            ->ordered()
            ->get()
            ->groupBy('category_id');

        $allCategories->each(function ($category) use ($sitesByCategory) {
            $category->sites = $sitesByCategory->get($category->id, collect());
        });

        $childCategories = $allCategories->filter(fn ($c) => $c->parent_id !== null);
        $parentCategories = $allCategories->filter(fn ($c) => $c->parent_id === null);

        return $parentCategories->map(function ($parent) use ($childCategories) {
            $parent->children = $childCategories->where('parent_id', $parent->id)->values();

            return $parent;
        })->filter(fn ($c) => $c->sites->isNotEmpty() || $c->children->isNotEmpty())
            ->values()
            ->map(fn ($category) => $category->toArray())
            ->all();
    }
}