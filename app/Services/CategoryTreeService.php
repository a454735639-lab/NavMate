<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Site;
use Illuminate\Support\Facades\Cache;

class CategoryTreeService
{
    public const TREE_CACHE_KEY = 'categories:public_tree';

    /** 按查看者等级的树缓存 key（游客0 / 登录1 / vip+2 共 3 个变体） */
    public const TREE_CACHE_KEYS = [
        0 => 'categories:tree_guest',
        1 => 'categories:tree_member',
        2 => 'categories:tree_vip',
    ];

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
        return $this->getTree(0);
    }

    /**
     * 按查看者角色等级构建分类树：
     *  - 0（游客）：仅 public 分组
     *  - 1（登录）：public + member
     *  - >=2（VIP 及以上）：public + member + vip
     *  - closed 分组对前台一律隐藏（仅后台可见）
     */
    public function getTree(int $viewerLevel): array
    {
        // 等级 >= 2 的查看者共享同一个树变体（vip/admin/super_admin 看到的一样）
        $bucket = max(0, min(2, $viewerLevel));
        $key = self::TREE_CACHE_KEYS[$bucket];

        return Cache::remember($key, self::TREE_CACHE_TTL, function () use ($bucket) {
            return $this->buildTree($bucket);
        });
    }

    protected function buildTree(int $bucket): array
    {
        // 该等级能看到的 visibility 档位
        $allowed = ['public'];
        if ($bucket >= 1) {
            $allowed[] = 'member';
        }
        if ($bucket >= 2) {
            $allowed[] = 'vip';
        }

        $allCategories = Category::active()
            ->ordered()
            ->whereIn('visibility', $allowed)
            ->get()
            ->keyBy('id');

        // 只取可见分类下的站点（closed/member+ 分组整组对低等级隐藏）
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

        $tree = $parentCategories->map(function ($parent) use ($childCategories) {
            $parent->children = $childCategories->where('parent_id', $parent->id)->values();

            return $parent;
        })->filter(fn ($c) => $c->sites->isNotEmpty() || $c->children->isNotEmpty())
            ->values()
            ->map(fn ($category) => $category->toArray())
            ->all();

        // toArray() 后树里仍可能残留 Collection 对象（sites/children 是动态设置的
        // 关联）。json_encode 能正常输出（Collection 实现了 JsonSerializable），但
        // file cache 的 serialize/unserialize 不允许类，读回来变成
        // __PHP_Incomplete_Class —— 前端表现为分组还在、站点全空。
        // 强制一次 JSON 往返，保证缓存值是纯数组。
        return json_decode(json_encode($tree), true) ?? $tree;
    }
}
