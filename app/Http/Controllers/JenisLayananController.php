<?php

namespace App\Http\Controllers;

use App\Models\JenisLayanan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JenisLayananController extends Controller
{
    protected array $eager = ['category:id,name,color', 'parent:id,name', 'bidangs:id,name', 'subBidangs:id,name,bidang_id'];

    public function index(Request $request): JsonResponse
    {
        $q = JenisLayanan::query()->with($this->eager)->orderBy('sort_order')->orderBy('name');

        if ($request->boolean('active_only')) {
            $q->where('is_active', true);
        }

        $bid = $request->integer('bidang_id');
        $sub = $request->integer('sub_bidang_id');

        if ($request->boolean('form')) {
            // Form aktivitas: global/inherit + cakupan bidang/sub yang cocok (kumulatif).
            $q->where(function ($w) use ($bid, $sub) {
                $w->whereIn('scope_level', ['global', 'inherit']);
                if ($bid) {
                    $w->orWhere(fn ($x) => $x->where('scope_level', 'bidang')->whereHas('bidangs', fn ($b) => $b->where('bidangs.id', $bid)));
                }
                if ($sub) {
                    $w->orWhere(fn ($x) => $x->where('scope_level', 'sub_bidang')->whereHas('subBidangs', fn ($s) => $s->where('sub_bidangs.id', $sub)));
                }
            });
        } else {
            if ($bid) {
                $q->whereHas('bidangs', fn ($b) => $b->where('bidangs.id', $bid));
            }
            if ($sub) {
                $q->whereHas('subBidangs', fn ($s) => $s->where('sub_bidangs.id', $sub));
            }
            if ($request->boolean('mine')) {
                $this->scopeToUser($q, $request->user());
            }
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
        $data = $this->inheritParentCategory($data);

        $scope = $this->resolveScope($request->user(), $data);
        $this->assertScopeAllowed($request->user(), $scope);

        $row = JenisLayanan::create($this->attrs($data, $scope));
        $this->syncScope($row, $scope);

        return response()->json($row->load($this->eager), 201);
    }

    public function update(Request $request, JenisLayanan $jenisLayanan): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageRecord($request->user(), $jenisLayanan);

        $data = $request->validate($this->rules($jenisLayanan->id));

        // Cegah self-parenting.
        if (array_key_exists('parent_id', $data) && (int) ($data['parent_id'] ?? 0) === $jenisLayanan->id) {
            $data['parent_id'] = null;
        }
        $data = $this->inheritParentCategory($data);

        // Re-hitung cakupan bila request menyertakan scope_level, atau saat punya/diset induk.
        $hasParent = ! empty($data['parent_id'] ?? $jenisLayanan->parent_id);
        if ($request->filled('scope_level') || $hasParent) {
            // Bila tingkat dikirim tanpa daftar id (mis. dari pengelola unit), pertahankan anggota pivot yang ada.
            if (($data['scope_level'] ?? null) === 'bidang' && ! $request->has('bidang_ids')) {
                $data['bidang_ids'] = $jenisLayanan->bidangs()->pluck('bidangs.id')->all();
            }
            if (($data['scope_level'] ?? null) === 'sub_bidang' && ! $request->has('sub_bidang_ids')) {
                $data['sub_bidang_ids'] = $jenisLayanan->subBidangs()->pluck('sub_bidangs.id')->all();
            }
            $merged = array_merge(['parent_id' => $jenisLayanan->parent_id], $data);
            $scope = $this->resolveScope($request->user(), $merged);
            $this->assertScopeAllowed($request->user(), $scope);
            $jenisLayanan->update($this->attrs($data, $scope));
            $this->syncScope($jenisLayanan, $scope);
            $this->cascadeToChildren($jenisLayanan);
        } else {
            // Edit field saja (mis. dari pengelola unit) → jangan ubah cakupan.
            $jenisLayanan->update(collect($data)->except(['bidang_ids', 'sub_bidang_ids', 'scope_level'])->all());
        }

        return response()->json($jenisLayanan->load($this->eager));
    }

    public function destroy(Request $request, JenisLayanan $jenisLayanan): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageRecord($request->user(), $jenisLayanan);

        $jenisLayanan->delete();

        return response()->json(['message' => 'deleted']);
    }

    protected function rules(?int $ignoreId = null): array
    {
        return [
            'name' => ($ignoreId ? 'sometimes' : 'required') . '|string|max:255',
            'scope_level' => 'nullable|in:inherit,global,bidang,sub_bidang',
            'bidang_ids' => 'array',
            'bidang_ids.*' => 'integer|exists:bidangs,id',
            'sub_bidang_ids' => 'array',
            'sub_bidang_ids.*' => 'integer|exists:sub_bidangs,id',
            'category_id' => 'nullable|exists:categories,id',
            'parent_id' => 'nullable|exists:jenis_layanans,id',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected function attrs(array $data, array $scope): array
    {
        $attrs = collect($data)->except(['bidang_ids', 'sub_bidang_ids', 'scope_level'])->all();
        $attrs['scope_level'] = $scope['scope_level'];

        return $attrs;
    }

    /** Anak mewarisi kategori induk bila belum punya kategori sendiri. */
    protected function inheritParentCategory(array $data): array
    {
        if (! empty($data['parent_id']) && empty($data['category_id'])) {
            $data['category_id'] = JenisLayanan::find($data['parent_id'])?->category_id;
        }

        return $data;
    }

    /**
     * Cakupan akhir. Anak mewarisi cakupan induk. Koordinator dikunci ke unit/sub-nya.
     * Eksklusif: inherit (ikut kategori) / global / beberapa bidang / beberapa sub.
     */
    protected function resolveScope(User $user, array $data): array
    {
        if (! empty($data['parent_id'])) {
            $parent = JenisLayanan::with(['bidangs:id', 'subBidangs:id'])->find($data['parent_id']);
            if ($parent) {
                return [
                    'scope_level' => $parent->scope_level ?: 'inherit',
                    'bidang_ids' => $parent->bidangs->pluck('id')->all(),
                    'sub_bidang_ids' => $parent->subBidangs->pluck('id')->all(),
                ];
            }
        }

        $level = $data['scope_level'] ?? 'inherit';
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

        if ($level === 'bidang') {
            $subIds = [];
        } elseif ($level === 'sub_bidang') {
            $bidangIds = [];
        } else {
            $bidangIds = [];
            $subIds = [];
        }

        return ['scope_level' => $level, 'bidang_ids' => $bidangIds, 'sub_bidang_ids' => $subIds];
    }

    protected function syncScope(JenisLayanan $jl, array $scope): void
    {
        $jl->bidangs()->sync($scope['scope_level'] === 'bidang' ? $scope['bidang_ids'] : []);
        $jl->subBidangs()->sync($scope['scope_level'] === 'sub_bidang' ? $scope['sub_bidang_ids'] : []);
    }

    /** Anak ikut cakupan induk: saat induk berubah, samakan semua anaknya. */
    protected function cascadeToChildren(JenisLayanan $jl): void
    {
        $scope = [
            'scope_level' => $jl->scope_level,
            'bidang_ids' => $jl->bidangs()->pluck('bidangs.id')->all(),
            'sub_bidang_ids' => $jl->subBidangs()->pluck('sub_bidangs.id')->all(),
        ];
        foreach (JenisLayanan::where('parent_id', $jl->id)->get() as $child) {
            $child->update(['scope_level' => $scope['scope_level']]);
            $this->syncScope($child, $scope);
        }
    }

    protected function scopeToUser($q, User $user): void
    {
        if ($user->isKoordinatorBidang()) {
            $bid = $user->bidang_id;
            $q->where(function ($w) use ($bid) {
                $w->whereHas('bidangs', fn ($b) => $b->where('bidangs.id', $bid))
                    ->orWhereHas('subBidangs', fn ($s) => $s->where('bidang_id', $bid));
            });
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

    protected function assertCanManageRecord(User $user, JenisLayanan $jl): void
    {
        if ($user->isAdmin()) {
            return;
        }
        if ($user->isKoordinatorBidang()) {
            $ok = $jl->bidangs()->where('bidangs.id', $user->bidang_id)->exists()
                || $jl->subBidangs()->where('bidang_id', $user->bidang_id)->exists();
            abort_unless($ok, 403, 'Di luar bidang Anda.');

            return;
        }
        if ($user->isKoordinatorSubbidang()) {
            abort_unless($jl->subBidangs()->where('sub_bidangs.id', $user->default_sub_bidang_id)->exists(), 403, 'Bukan sub-bidang Anda.');

            return;
        }
        abort(403);
    }
}
