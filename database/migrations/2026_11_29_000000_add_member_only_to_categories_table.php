<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 分类级「会员可见」开关。
 *
 * member_only=true 的分类及其站点只对已登录的前台会员展示；
 * 游客（未登录）看不到该分类、也看不到组内站点。
 * 由 SiteController / CategoryTreeService 按当前会话登录态过滤。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'member_only')) {
                $table->boolean('member_only')->default(false)->after('is_active');
            }
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (Schema::hasColumn('categories', 'member_only')) {
                $table->dropColumn('member_only');
            }
        });
    }
};
