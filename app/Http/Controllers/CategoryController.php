<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\SubBidang;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = Category::query()
            ->with(['bidang:id,name', 'subBidang:id,name,bidang_id'])
            ->orderBy('sort_order')->orderBy('name');

        if ($request->boolean('active_only')) {
            $q->where('is_active', true);
        }
        if ($bid = $request->integer('bidang_id')) {
            $q->where('bidang_id', $bid);
        }
        if ($sub = $request->integer('sub_bidang_id')) {
            $q->where('sub_bidang_id', $sub);
        }
        if ($request->boolean('mine')) {
            $this->scopeToUser($q, $request->user());
        }
        if ($s = $request->string('search')->toString()) {
            $q->where('name', 'ilike', '%' . $s . '%');
        }

        return response()->json($q->get());
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeManageMaster($request);

        $data = $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'bidang_id' => 'nullable|exists:bidangs,id',
            'sub_bidang_id' => 'nullable|exists:sub_bidangs,id',
            'color' => 'nullable|string|max:16',
            'icon' => 'nullable|string|max:32',
            'is_violation' => 'boolean',
            'is_service' => 'boolean',
            'is_perizinan' => 'boolean',
            'is_count_only' => 'boolean',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $data = $this->normalizeScope($request->user(), $data);
        $this->assertCanManageData($request->user(), $data);
        $category = Category::create($data);

        return response()->json($category->load(['bidang:id,name', 'subBidang:id,name,bidang_id']), 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json($category);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageRecord($request->user(), $category);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255|unique:categories,name,' . $category->id,
            'bidang_id' => 'nullable|exists:bidangs,id',
            'sub_bidang_id' => 'nullable|exists:sub_bidangs,id',
            'color' => 'nullable|string|max:16',
            'icon' => 'nullable|string|max:32',
            'is_violation' => 'boolean',
            'is_service' => 'boolean',
            'is_perizinan' => 'boolean',
            'is_count_only' => 'boolean',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $data = $this->normalizeScope($request->user(), $data);
        $this->assertCanManageData($request->user(), array_merge(
            ['bidang_id' => $category->bidang_id, 'sub_bidang_id' => $category->sub_bidang_id],
            $data,
        ));
        $category->update($data);

        return response()->json($category->load(['bidang:id,name', 'subBidang:id,name,bidang_id']));
    }

    /**
     * Turunkan/paksa cakupan kategori sesuai role. Admin bebas; koordinator dikunci ke unitnya.
     * Sub-bidang menentukan bidang induknya.
     */
    protected function normalizeScope(User $user, array $data): array
    {
        if ($user->isKoordinatorSubbidang()) {
            $data['sub_bidang_id'] = $user->default_sub_bidang_id;
        }
        if (! empty($data['sub_bidang_id'])) {
            $data['bidang_id'] = SubBidang::find($data['sub_bidang_id'])?->bidang_id;
        } elseif ($user->isKoordinatorBidang()) {
            $data['bidang_id'] = $user->bidang_id;
        }

        return $data;
    }

    protected function scopeToUser($q, User $user): void
    {
        if ($user->isKoordinatorBidang()) {
            $q->where('bidang_id', $user->bidang_id);
        } elseif ($user->isKoordinatorSubbidang()) {
            $q->where('sub_bidang_id', $user->default_sub_bidang_id);
        }
    }

    protected function assertCanManageData(User $user, array $data): void
    {
        if ($user->isAdmin()) {
            return;
        }
        if ($user->isKoordinatorBidang()) {
            abort_unless(($data['bidang_id'] ?? null) == $user->bidang_id, 403, 'Di luar bidang Anda.');

            return;
        }
        if ($user->isKoordinatorSubbidang()) {
            abort_unless(($data['sub_bidang_id'] ?? null) == $user->default_sub_bidang_id, 403, 'Bukan sub-bidang Anda.');

            return;
        }
        abort(403);
    }

    protected function assertCanManageRecord(User $user, Category $category): void
    {
        if ($user->isAdmin()) {
            return;
        }
        if ($user->isKoordinatorBidang()) {
            abort_unless($category->bidang_id == $user->bidang_id, 403, 'Di luar bidang Anda.');

            return;
        }
        if ($user->isKoordinatorSubbidang()) {
            abort_unless($category->sub_bidang_id == $user->default_sub_bidang_id, 403, 'Bukan sub-bidang Anda.');

            return;
        }
        abort(403);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageRecord($request->user(), $category);

        if ($category->reportItems()->exists()) {
            return response()->json([
                'message' => 'Kategori tidak bisa dihapus karena masih dipakai laporan.',
            ], 422);
        }

        $category->delete();

        return response()->json(['message' => 'deleted']);
    }
}
