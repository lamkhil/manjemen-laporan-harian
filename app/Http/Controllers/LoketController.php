<?php

namespace App\Http\Controllers;

use App\Models\Loket;
use App\Models\SubBidang;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = Loket::query()->with('subBidangs:id,name,bidang_id')->orderBy('sort_order')->orderBy('name');

        if ($request->boolean('active_only')) {
            $q->where('is_active', true);
        }
        if ($subId = $request->integer('sub_bidang_id')) {
            $q->whereHas('subBidangs', fn ($s) => $s->whereKey($subId));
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
            'name' => 'required|string|max:255',
            'sub_bidang_id' => 'nullable|exists:sub_bidangs,id',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $user = $request->user();
        if ($user->isKoordinatorSubbidang()) {
            $data['sub_bidang_id'] = $user->default_sub_bidang_id;
        }
        $this->assertCanManageSubBidang($user, $data['sub_bidang_id'] ?? null);

        $loket = Loket::create($data);

        return response()->json($loket->load('subBidang:id,name,bidang_id'), 201);
    }

    public function update(Request $request, Loket $loket): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageSubBidang($request->user(), $loket->sub_bidang_id);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'sub_bidang_id' => 'nullable|exists:sub_bidangs,id',
            'description' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        if (array_key_exists('sub_bidang_id', $data)) {
            if ($request->user()->isKoordinatorSubbidang()) {
                $data['sub_bidang_id'] = $request->user()->default_sub_bidang_id;
            }
            // Pastikan tujuan pemindahan masih di dalam scope.
            $this->assertCanManageSubBidang($request->user(), $data['sub_bidang_id']);
        }

        $loket->update($data);

        return response()->json($loket->load('subBidang:id,name,bidang_id'));
    }

    public function destroy(Request $request, Loket $loket): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageSubBidang($request->user(), $loket->sub_bidang_id);

        $loket->delete();

        return response()->json(['message' => 'deleted']);
    }

    protected function scopeToUser($q, User $user): void
    {
        if ($user->isKoordinatorBidang()) {
            $q->whereHas('subBidang', fn ($s) => $s->where('bidang_id', $user->bidang_id));
        } elseif ($user->isKoordinatorSubbidang()) {
            $q->where('sub_bidang_id', $user->default_sub_bidang_id);
        }
    }

    /**
     * Pastikan user boleh mengelola loket pada sub-bidang tertentu.
     */
    protected function assertCanManageSubBidang(User $user, ?int $subBidangId): void
    {
        if ($user->isAdmin()) {
            return;
        }
        if ($user->isKoordinatorBidang()) {
            $bidangId = $subBidangId ? SubBidang::whereKey($subBidangId)->value('bidang_id') : null;
            abort_unless($bidangId && $bidangId == $user->bidang_id, 403, 'Loket di luar unit Anda.');

            return;
        }
        if ($user->isKoordinatorSubbidang()) {
            abort_unless($subBidangId && $subBidangId == $user->default_sub_bidang_id, 403, 'Loket bukan sub-bidang Anda.');

            return;
        }
        abort(403);
    }
}
