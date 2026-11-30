<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Site;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class CategoryTreeService
{
    public const TREE_CACHE_KEY = 'categories:public_tree';

    protected const TREE_CACHE_TTL = 300;

    /** Guard against accidental deep trees / corrupted parent_id cycles. */
    private const MAX_DEPTH = 8;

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
        return Cache::remember(self::TREE_CACHE_KEY, self::TREE_CACHE_TTL, function () {
            return $this->buildPublicTree();
        });
    }

    protected function buildPublicTree(): array
    {
        $sitesByCategory = Site::active()
            ->public()
            ->ordered()
            ->get()
            ->groupBy('category_id');

        $allCategories = Category::active()
            ->ordered()
            ->get()
            ->keyBy('id');

        $allCategories->each(function ($category) use ($sitesByCategory) {
            $category->sites = $sitesByCategory->get($category->id, collect());
        });

        $childrenByParent = $allCategories->groupBy(fn ($category) => $category->parent_id ?? 0);

        return array_map(
            fn (array $node) => $node['data'],
            $this->buildBranch(null, $childrenByParent, [], 0)
        );
    }

    /**
     * Recursively assemble a branch. Nodes without sites anywhere below them
     * are dropped so the public tree only shows meaningful categories.
     *
     * @param  Collection<int, Collection>  $childrenByParent
     * @param  array<int, int>  $ancestors  IDs on the current path, for cycle detection.
     * @return array<int, array{data: array<string, mixed>, has_sites: bool}>
     */
    private function buildBranch(?int $parentId, Collection $childrenByParent, array $ancestors, int $depth): array
    {
        if ($depth >= self::MAX_DEPTH) {
            return [];
        }

        $branch = [];

        foreach ($childrenByParent->get($parentId ?? 0, collect()) as $category) {
            // A corrupted parent_id could form a cycle; skip rather than loop.
            if (in_array($category->id, $ancestors, true)) {
                continue;
            }

            $children = $this->buildBranch(
                $category->id,
                $childrenByParent,
                [...$ancestors, $category->id],
                $depth + 1
            );

            $hasSites = $category->sites->isNotEmpty();
            if (! $hasSites && empty($children)) {
                continue;
            }

            $data = $category->toArray();
            $data['children'] = array_map(fn (array $node) => $node['data'], $children);

            $branch[] = [
                'data' => $data,
                'has_sites' => $hasSites || ! empty($children),
            ];
        }

        return $branch;
    }
}
