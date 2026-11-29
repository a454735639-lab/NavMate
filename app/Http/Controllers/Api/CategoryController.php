<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CategoryTreeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class CategoryController extends Controller
{
    public function index(CategoryTreeService $treeService): JsonResponse
    {
        // 游客=0；登录用户按 role 定级（user=1 / vip=2 / admin=3 / super_admin=4）
        $level = Auth::check() ? Auth::user()->roleLevel() : 0;

        $categories = $treeService->getTree($level);

        return response()->json($categories);
    }
}
