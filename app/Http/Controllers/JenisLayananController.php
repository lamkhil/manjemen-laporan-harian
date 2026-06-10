<?php

namespace App\Http\Controllers;

use App\Models\JenisLayanan;
use App\Models\SubBidang;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class JenisLayananController extends Controller
{
    protected array $eager = ['bidang:id,name', 'subBidang:id,name,bidang_id', 'category:id,name,color', 'parent:id,name'];

    public function index(Request $request): JsonResponse
    {
        $q = JenisLayanan::query()->with($this->eager)->orderBy('sort_order')->orderBy('name');

        if ($request->boolean('active_only')) {
            $q->where('is_active', true);
        }

        $bid = $request->integer('bidang_id');
        $sub = $request->integer('sub_bidang_id');

        if ($request->boolean('form')) {
            // Untuk form aktivitas: gabungan GLOBAL + per-BIDANG + spesifik SUB-BIDANG.
            $q->where(function ($w) use ($bid, $sub) {
                $w->where(fn ($g) => $g->whereNull('bidang_id')->whereNull('sub_bidang_id'));
                if ($bid) {
                    $w->orWhere(fn ($b) => $b->where('bidang_id', $bid)->whereNull('sub_bidang_id'));
                }
                if ($sub) {
                    $w->orWhere('sub_bidang_id', $sub);
                }
            });
        } else {
            if ($bid) {
                $q->where('bidang_id', $bid);
            }
            if ($sub) {
                $q->where('sub_bidang_id', $sub);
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

        $data = $request->validate([
            'bidang_id' => 'nullable|exists:bidangs,id',
            'sub_bidang_id' => 'nullable|exists:sub_bidangs,id',
            'category_id' => 'nullable|exists:categories,id',
            'parent_id' => 'nullable|exists:jenis_layanans,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $data = $this->normalizeScope($request->user(), $data);
        $this->assertCanManageData($request->user(), $data);

        $row = JenisLayanan::create($data);

        return response()->json($row->load($this->eager), 201);
    }

    public function update(Request $request, JenisLayanan $jenisLayanan): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageRecord($request->user(), $jenisLayanan);

        $data = $request->validate([
            'bidang_id' => 'nullable|exists:bidangs,id',
            'sub_bidang_id' => 'nullable|exists:sub_bidangs,id',
            'category_id' => 'nullable|exists:categories,id',
            'parent_id' => 'nullable|exists:jenis_layanans,id',
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        if (! $request->user()->isAdmin()) {
            // Koordinator tidak boleh memindah cakupan.
            unset($data['bidang_id'], $data['sub_bidang_id']);
        } elseif (array_key_exists('sub_bidang_id', $data) && ! empty($data['sub_bidang_id'])) {
            $data['bidang_id'] = SubBidang::find($data['sub_bidang_id'])?->bidang_id;
        }

        // Anak mewarisi cakupan induk (induk menentukan bidang & sub-bidang).
        $data = $this->inheritParentScope($data);
        // Cegah self-parenting.
        if (array_key_exists('parent_id', $data) && (int) $data['parent_id'] === $jenisLayanan->id) {
            $data['parent_id'] = null;
        }

        $jenisLayanan->update($data);

        return response()->json($jenisLayanan->load($this->eager));
    }

    public function destroy(Request $request, JenisLayanan $jenisLayanan): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageRecord($request->user(), $jenisLayanan);

        $jenisLayanan->delete();

        return response()->json(['message' => 'deleted']);
    }

    /**
     * Turunkan/paksa cakupan sesuai role sebelum disimpan.
     */
    protected function normalizeScope(User $user, array $data): array
    {
        if ($user->isKoordinatorSubbidang()) {
            $data['sub_bidang_id'] = $user->default_sub_bidang_id;
        }
        if (! empty($data['sub_bidang_id'])) {
            // Sub-bidang menentukan bidang induknya.
            $data['bidang_id'] = SubBidang::find($data['sub_bidang_id'])?->bidang_id;
        } elseif ($user->isKoordinatorBidang()) {
            $data['bidang_id'] = $user->bidang_id;
        }

        // Jika punya induk, cakupan mengikuti induk (induk yang menang).
        return $this->inheritParentScope($data);
    }

    /**
     * Anak jenis layanan mewarisi cakupan (bidang/sub-bidang) dari induknya.
     * Kategori diwarisi hanya bila anak belum menentukan kategori sendiri.
     */
    protected function inheritParentScope(array $data): array
    {
        if (empty($data['parent_id'])) {
            return $data;
        }
        $parent = JenisLayanan::find($data['parent_id']);
        if ($parent) {
            $data['bidang_id'] = $parent->bidang_id;
            $data['sub_bidang_id'] = $parent->sub_bidang_id;
            if (empty($data['category_id'])) {
                $data['category_id'] = $parent->category_id;
            }
        }

        return $data;
    }

    protected function scopeToUser($q, User $user): void
    {
        if ($user->isKoordinatorBidang()) {
            $bid = $user->bidang_id;
            $q->where(function ($w) use ($bid) {
                $w->where('bidang_id', $bid)
                    ->orWhereHas('subBidang', fn ($s) => $s->where('bidang_id', $bid));
            });
        } elseif ($user->isKoordinatorSubbidang()) {
            $q->where('sub_bidang_id', $user->default_sub_bidang_id);
        }
    }

    protected function assertCanManageData(User $user, array $data): void
    {
        if ($user->isAdmin()) {
            return;
        }
        $bid = $data['bidang_id'] ?? null;
        $sub = $data['sub_bidang_id'] ?? null;
        if ($user->isKoordinatorBidang()) {
            abort_unless($bid && $bid == $user->bidang_id, 403, 'Di luar bidang Anda.');

            return;
        }
        if ($user->isKoordinatorSubbidang()) {
            abort_unless($sub && $sub == $user->default_sub_bidang_id, 403, 'Bukan sub-bidang Anda.');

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
            $ok = $jl->bidang_id == $user->bidang_id
                || ($jl->sub_bidang_id && optional($jl->subBidang)->bidang_id == $user->bidang_id);
            abort_unless($ok, 403, 'Di luar bidang Anda.');

            return;
        }
        if ($user->isKoordinatorSubbidang()) {
            abort_unless($jl->sub_bidang_id == $user->default_sub_bidang_id, 403, 'Bukan sub-bidang Anda.');

            return;
        }
        abort(403);
    }
}
