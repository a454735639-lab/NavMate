<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'icon', 'sort_order', 'is_active', 'member_only', 'visibility', 'parent_id'])]
class Category extends Model
{
    use HasFactory;

    /**
     * 分组可见性 → 最低可看的角色等级：
     * public=0（游客）、member=1（登录）、vip=2（VIP+）、closed=99（仅后台）
     */
    public const VISIBILITY_MIN_LEVEL = [
        'public' => 0,
        'member' => 1,
        'vip' => 2,
        'closed' => 99,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'member_only' => 'boolean',
            'sort_order' => 'integer',
            'parent_id' => 'integer',
        ];
    }

    /** 指定角色等级能否看到本分组 */
    public function visibleToLevel(int $level): bool
    {
        $min = self::VISIBILITY_MIN_LEVEL[$this->visibility] ?? 0;

        return $level >= $min;
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    /**
     * 父分类关系
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * 子分类关系
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->ordered();
    }

    /**
     * 只获取激活的分类
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * 按排序和名称排序
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * 只获取根分类（无父分类）
     */
    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }
}
