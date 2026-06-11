<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    private const WITH = ['bidangs:id,name', 'subBidangs:id,name,bidang_id'];

    public function index(Request $request): JsonResponse
    {
        $q = Category::query()
            ->with(self::WITH)
            ->orderBy('sort_order')->orderBy('name');

        if ($request->boolean('active_only')) {
            $q->where('is_active', true);
        }
        if ($bid = $request->integer('bidang_id')) {
            $q->whereHas('bidangs', fn ($b) => $b->where('bidangs.id', $bid));
        }
        if ($sub = $request->integer('sub_bidang_id')) {
            $q->whereHas('subBidangs', fn ($s) => $s->where('sub_bidangs.id', $sub));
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

        $data = $request->validate($this->rules());

        $scope = $this->resolveScope($request->user(), $data);
        $this->assertScopeAllowed($request->user(), $scope);

        $category = Category::create($this->attrs($data, $scope));
        $this->syncScope($category, $scope);

        return response()->json($category->load(self::WITH), 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json($category->load(self::WITH));
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageRecord($request->user(), $category);

        $data = $request->validate($this->rules($category->id));

        if ($request->has('scope_level')) {
            $scope = $this->resolveScope($request->user(), $data);
            $this->assertScopeAllowed($request->user(), $scope);
            $category->update($this->attrs($data, $scope));
            $this->syncScope($category, $scope);
        } else {
            // Edit tanpa info cakupan (mis. dari pengelola Unit/Sub) → jangan ubah cakupan.
            $category->update(collect($data)->except(['bidang_ids', 'sub_bidang_ids', 'scope_level'])->all());
        }

        return response()->json($category->load(self::WITH));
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

    /** Aturan validasi store/update (id diberikan saat update untuk unique). */
    protected function rules(?int $ignoreId = null): array
    {
        return [
            'name' => ($ignoreId ? 'sometimes' : 'required') . '|string|max:255|unique:categories,name' . ($ignoreId ? ',' . $ignoreId : ''),
            'scope_level' => 'nullable|in:global,bidang,sub_bidang',
            'bidang_ids' => 'array',
            'bidang_ids.*' => 'integer|exists:bidangs,id',
            'sub_bidang_ids' => 'array',
            'sub_bidang_ids.*' => 'integer|exists:sub_bidangs,id',
            'color' => 'nullable|string|max:16',
            'icon' => 'nullable|string|max:32',
            'is_violation' => 'boolean',
            'is_service' => 'boolean',
            'is_perizinan' => 'boolean',
            'is_count_only' => 'boolean',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Atribut non-relasi yang disimpan ke kolom categories. */
    protected function attrs(array $data, array $scope): array
    {
        $attrs = collect($data)->except(['bidang_ids', 'sub_bidang_ids', 'scope_level'])->all();
        $attrs['scope_level'] = $scope['scope_level'];

        return $attrs;
    }

    /**
     * Tentukan cakupan akhir sesuai role. Admin bebas; koordinator dikunci ke unit/sub-nya.
     * Cakupan bersifat eksklusif: global / beberapa bidang / beberapa sub bidang.
     */
    protected function resolveScope(User $user, array $data): array
    {
        $level = $data['scope_level'] ?? 'global';
        $bidangIds = array_values(array_unique(array_map('intval', $data['bidang_ids'] ?? [])));
        $subIds = array_values(array_unique(array_map('intval', $data['sub_bidang_ids'] ?? [])));

        if ($user->isKoordinatorSubbidang()) {
            $level = 'sub_bidang';
            $subIds = array_values(array_filter([(int) $user->default_sub_bidang_id]));
            $bidangIds = [];
        } elseif ($user->isKoordinatorBidang()) {
            $level = 'bidang';
            $bidangIds = array_values(array_filter([(int) $user->bidang_id]));
            $subIds = [];
        }

        // Bersihkan sesuai tingkat tampil terpilih.
        if ($level === 'bidang') {
            $subIds = [];
        } elseif ($level === 'sub_bidang') {
            $bidangIds = [];
        } else {
            $level = 'global';
            $bidangIds = [];
            $subIds = [];
        }

        return ['scope_level' => $level, 'bidang_ids' => $bidangIds, 'sub_bidang_ids' => $subIds];
    }

    protected function syncScope(Category $category, array $scope): void
    {
        $category->bidangs()->sync($scope['scope_level'] === 'bidang' ? $scope['bidang_ids'] : []);
        $category->subBidangs()->sync($scope['scope_level'] === 'sub_bidang' ? $scope['sub_bidang_ids'] : []);
    }

    protected function scopeToUser($q, User $user): void
    {
        if ($user->isKoordinatorBidang()) {
            $q->whereHas('bidangs', fn ($b) => $b->where('bidangs.id', $user->bidang_id));
        } elseif ($user->isKoordinatorSubbidang()) {
            $q->whereHas('subBidangs', fn ($s) => $s->where('sub_bidangs.id', $user->default_sub_bidang_id));
        }
    }

    protected function assertScopeAllowed(User $user, array $scope): void
    {
        if ($user->isAdmin()) {
            return;
        }
        if ($user->isKoordinatorBidang()) {
            abort_unless(empty($scope['sub_bidang_ids']), 403, 'Di luar bidang Anda.');
            foreach ($scope['bidang_ids'] as $id) {
                abort_unless($id == $user->bidang_id, 403, 'Di luar bidang Anda.');
            }

            return;
        }
        if ($user->isKoordinatorSubbidang()) {
            abort_unless(empty($scope['bidang_ids']), 403, 'Bukan sub-bidang Anda.');
            foreach ($scope['sub_bidang_ids'] as $id) {
                abort_unless($id == $user->default_sub_bidang_id, 403, 'Bukan sub-bidang Anda.');
            }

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
            abort_unless($category->bidangs()->where('bidangs.id', $user->bidang_id)->exists(), 403, 'Di luar bidang Anda.');

            return;
        }
        if ($user->isKoordinatorSubbidang()) {
            abort_unless($category->subBidangs()->where('sub_bidangs.id', $user->default_sub_bidang_id)->exists(), 403, 'Bukan sub-bidang Anda.');

            return;
        }
        abort(403);
    }
}
