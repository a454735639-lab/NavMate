<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password', 'avatar', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /** 角色等级：数字越大权限越高 */
    public const ROLE_LEVELS = [
        'user' => 1,
        'vip' => 2,
        'admin' => 3,
        'super_admin' => 4,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /** 当前用户的角色等级（游客为 0，由调用方处理） */
    public function roleLevel(): int
    {
        return self::ROLE_LEVELS[$this->role] ?? 1;
    }

    protected function avatar(): Attribute
    {
        // Uploaded to the 'public' disk (AuthController) — resolve the URL
        // from that same disk instead of relying on the default disk
        return Attribute::make(
            get: fn ($value) => $value ? Storage::disk('public')->url($value) : null,
        );
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function layout(): HasOne
    {
        return $this->hasOne(UserLayout::class);
    }

    public function links(): HasMany
    {
        return $this->hasMany(UserLink::class)->orderBy('sort_order');
    }
}
