<?php

namespace App\Http\Controllers;

use App\Models\SubBidang;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubBidangController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = SubBidang::query()->with('bidang:id,name')->orderBy('sort_order')->orderBy('name');

        if ($request->boolean('active_only')) {
            $q->where('is_active', true);
        }
        if ($bid = $request->integer('bidang_id')) {
            $q->where('bidang_id', $bid);
        }
        if ($request->boolean('mine')) {
            $this->scopeToUser($q, $request->user());
        }
        if ($s = $request->string('search')->toString()) {
            $q->where('name', 'ilike', '%' . $s . '%');
        }

        $q->with(['lokets' => function ($w) use ($request) {
            if ($request->boolean('active_only')) {
                $w->where('is_active', true);
            }
        }]);

        return response()->json($q->get());
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeManageMaster($request);

        $data = $request->validate([
            'bidang_id' => 'nullable|exists:bidangs,id',
            'name' => 'required|string|max:255|unique:sub_bidangs,name',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $user = $request->user();
        // Koordinator sub-bidang tidak boleh membuat sub-bidang baru.
        abort_if($user->isKoordinatorSubbidang(), 403, 'Koordinator sub-bidang tidak dapat menambah sub-bidang.');
        // Koordinator bidang hanya boleh membuat sub-bidang di unitnya.
        if ($user->isKoordinatorBidang()) {
            $data['bidang_id'] = $user->bidang_id;
        }

        $subBidang = SubBidang::create($data);

        return response()->json($subBidang->load('bidang:id,name'), 201);
    }

    public function update(Request $request, SubBidang $subBidang): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageRecord($request->user(), $subBidang);

        $data = $request->validate([
            'bidang_id' => 'nullable|exists:bidangs,id',
            'name' => 'sometimes|string|max:255|unique:sub_bidangs,name,' . $subBidang->id,
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        // Hanya admin yang boleh memindah sub-bidang ke unit lain.
        if (! $request->user()->isAdmin()) {
            unset($data['bidang_id']);
        }

        $subBidang->update($data);

        return response()->json($subBidang->load('bidang:id,name'));
    }

    public function destroy(Request $request, SubBidang $subBidang): JsonResponse
    {
        $this->authorizeManageMaster($request);
        abort_if($request->user()->isKoordinatorSubbidang(), 403, 'Koordinator sub-bidang tidak dapat menghapus sub-bidang.');
        $this->assertCanManageRecord($request->user(), $subBidang);

        $subBidang->delete();

        return response()->json(['message' => 'deleted']);
    }

    /** Urutan tampilan per sub-bidang (override) — tidak mengubah sort_order asli item. */
    public function order(Request $request, SubBidang $subBidang): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageRecord($request->user(), $subBidang);

        $data = $request->validate([
            'type' => 'required|in:category,jenis_layanan,loket',
            'ids' => 'array',
            'ids.*' => 'integer',
        ]);

        $orders = $subBidang->display_orders ?? [];
        $orders[$data['type']] = array_values($data['ids'] ?? []);
        $subBidang->display_orders = $orders;
        $subBidang->save();

        return response()->json($subBidang->load('bidang:id,name'));
    }

    protected function scopeToUser($q, User $user): void
    {
        if ($user->isKoordinatorBidang()) {
            $q->where('bidang_id', $user->bidang_id);
        } elseif ($user->isKoordinatorSubbidang()) {
            $q->where('id', $user->default_sub_bidang_id);
        }
    }

    protected function assertCanManageRecord(User $user, SubBidang $subBidang): void
    {
        if ($user->isAdmin()) {
            return;
        }
        if ($user->isKoordinatorBidang()) {
            abort_unless($subBidang->bidang_id == $user->bidang_id, 403, 'Sub-bidang di luar unit Anda.');

            return;
        }
        if ($user->isKoordinatorSubbidang()) {
            abort_unless($subBidang->id == $user->default_sub_bidang_id, 403, 'Bukan sub-bidang Anda.');

            return;
        }
        abort(403);
    }
}
