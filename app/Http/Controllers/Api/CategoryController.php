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
        // 已登录会员可见 member_only 分类；游客只看到公开分类
        $categories = $treeService->getTree(Auth::check());

        return response()->json($categories);
    }
}