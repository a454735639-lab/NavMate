<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /** 前台用户角色（等级递增） */
    public const ROLES = ['user', 'vip', 'admin', 'super_admin'];

    public function index(Request $request): JsonResource
    {
        $request->validate(['limit' => 'integer|min:1|max:100']);

        $query = User::query();

        if ($request->filled('keyword')) {
            $keyword = str_replace(['%', '_'], ['\\%', '\\_'], $request->input('keyword'));
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%");
            });
        }

        $users = $query->orderBy('id', 'desc')
            ->paginate((int) $request->input('limit', 15));

        return JsonResource::make($users)->additional([
            'code' => 0,
            'msg' => '',
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'role' => ['sometimes', 'string', Rule::in(self::ROLES)],
            'is_admin' => 'sometimes|boolean',
            'name' => 'sometimes|string|max:255',
        ]);

        if (isset($data['role'])) {
            // 不能降级最后一个 admin 及以上角色
            if ($user->roleLevel() >= 3 && ! in_array($data['role'], ['admin', 'super_admin'])) {
                $seniorCount = User::whereIn('role', ['admin', 'super_admin'])->count();
                if ($seniorCount <= 1) {
                    return response()->json(['message' => '不能降级最后一个管理员角色的用户'], 422);
                }
            }
            $user->role = $data['role'];
            // 同步旧字段（兼容官方 is_admin 语义）
            $user->is_admin = in_array($data['role'], ['admin', 'super_admin']);
        }
        if (isset($data['name'])) {
            $user->name = $data['name'];
        }
        $user->save();

        return response()->json(['code' => 0, 'msg' => '更新成功', 'data' => $user->fresh()]);
    }

    public function verifyEmail(User $user): JsonResponse
    {
        if ($user->email_verified_at) {
            return response()->json(['code' => 0, 'msg' => '该邮箱已验证']);
        }

        $user->email_verified_at = now();
        $user->save();

        return response()->json(['code' => 0, 'msg' => '邮箱已验证', 'data' => $user->fresh()]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        // 不能删除最后一个 admin 及以上角色
        if ($user->roleLevel() >= 3) {
            $seniorCount = User::whereIn('role', ['admin', 'super_admin'])->count();
            if ($seniorCount <= 1) {
                return response()->json(['message' => '不能删除最后一个管理员角色的用户'], 422);
            }
        }

        $user->delete();

        return response()->json(['code' => 0, 'msg' => '删除成功']);
    }
}
