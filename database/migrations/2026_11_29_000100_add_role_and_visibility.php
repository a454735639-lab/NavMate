<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 角色分级 + 分组可见性分级。
 *
 * users.role:        user(1) < vip(2) < admin(3) < super_admin(4)，注册默认 user
 *                    从 is_admin 迁移：is_admin=true → admin
 * categories.visibility: public(游客可见) / member(登录可见) / vip(VIP可见) / closed(仅后台)
 *                    从 member_only 迁移：true → member，false → public
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role', 20)->default('user')->after('remember_token');
            });
            // 迁移已有管理员标记
            DB::table('users')->where('is_admin', true)->update(['role' => 'admin']);
        }

        if (! Schema::hasColumn('categories', 'visibility')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->string('visibility', 20)->default('public')->after('is_active');
            });
            // 迁移 member_only
            if (Schema::hasColumn('categories', 'member_only')) {
                DB::table('categories')->where('member_only', true)->update(['visibility' => 'member']);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('visibility'));
    }
};
