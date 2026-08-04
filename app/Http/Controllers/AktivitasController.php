<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\Report;
use App\Models\ReportItem;
use App\Models\ReportItemPhoto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AktivitasController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $q = ReportItem::query()
            ->with([
                'category:id,name,color,is_violation,is_service,is_perizinan',
                'subBidang:id,name',
                'loket:id,name',
                'jenisLayanan:id,name',
                'petugas:id,name,nip',
                'photos',
                'report:id,user_id,bidang_id,report_date,title,status,violations_count',
                'report.user:id,name',
                'report.bidang:id,name',
            ])
            ->orderByDesc(Report::select('report_date')->whereColumn('reports.id', 'report_items.report_id'))
            ->orderByDesc('report_items.id');

        // Filter unit/bidang & sub-bidang mendukung pilihan tunggal atau banyak (array).
        $bidangIds = array_filter((array) $request->input('bidang_id', []));

        // Sub-bidang: nilai 'none' berarti "tanpa sub bidang" (sub_bidang_id NULL).
        $rawSubIds = array_filter((array) $request->input('sub_bidang_id', []), fn($v) => $v !== '' && $v !== null);
        $wantNullSub = in_array('none', array_map('strval', $rawSubIds), true);
        $subBidangIds = array_values(array_filter($rawSubIds, fn($v) => is_numeric($v)));

        // Visibilitas: daftar Aktivitas ter-scope ke unit/sub-bidang user.
        // Konteks rekap/report (Beranda, Rekap) melewati pembatasan dengan param `all=1`.
        if (! $request->boolean('all')) {
            $q->visibleTo($user);
        }

        $q->whereHas('report', function ($w) use ($request, $bidangIds) {
            if ($from = $request->date('from')) {
                $w->whereDate('report_date', '>=', $from);
            }
            if ($to = $request->date('to')) {
                $w->whereDate('report_date', '<=', $to);
            }
            if ($date = $request->date('date')) {
                $w->whereDate('report_date', $date);
            }
            if ($bidangIds) {
                $w->whereIn('bidang_id', $bidangIds);
            }
        });

        if ($subBidangIds || $wantNullSub) {
            $q->where(function ($w) use ($subBidangIds, $wantNullSub) {
                if ($subBidangIds) {
                    $w->orWhereIn('sub_bidang_id', $subBidangIds);
                }
                if ($wantNullSub) {
                    $w->orWhereNull('sub_bidang_id');
                }
            });
        }
        if ($catId = $request->integer('category_id')) {
            $q->where('category_id', $catId);
        }
        if ($s = $request->string('search')->toString()) {
            $q->where(function ($w) use ($s) {
                $w->where('applicant_name', 'ilike', "%$s%")
                    ->orWhere('nib', 'ilike', "%$s%")
                    ->orWhere('company', 'ilike', "%$s%")
                    ->orWhere('complaint', 'ilike', "%$s%");
            });
        }

        $perPage = (int) $request->integer('per_page', 25);
        $perPage = max(1, min($perPage, 100));

        return response()->json($q->paginate($perPage));
    }

    public function show(Request $request, ReportItem $aktivita): JsonResponse
    {
        $this->authorizeAccess($request, $aktivita);

        $aktivita->load([
            'category',
            'subBidang:id,name',
            'loket:id,name',
            'jenisLayanan:id,name',
            'petugas:id,name,nip',
            'photos',
            'report:id,user_id,bidang_id,report_date,title,status,notes,time_start,time_end,violations_count',
            'report.user:id,name',
            'report.bidang:id,name',
        ]);

        return response()->json($aktivita);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'report_date' => 'required|date',
            'petugas_id' => 'nullable|exists:users,id',
            'bidang_id' => 'nullable|exists:bidangs,id',
            'time' => 'nullable|date_format:H:i',
            'location' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'sub_bidang_id' => 'nullable|exists:sub_bidangs,id',
            'loket_id' => 'nullable|exists:lokets,id',
            'jenis_layanan_id' => 'nullable|exists:jenis_layanans,id',
            'jumlah' => 'nullable|integer|min:1',
            'berkas_masuk' => 'nullable|integer|min:0',
            'perlu_perbaikan' => 'nullable|integer|min:0',
            'proses' => 'nullable|integer|min:0',
            'selesai' => 'nullable|integer|min:0',
            'nib' => 'nullable|string|max:64',
            'applicant_name' => 'nullable|string|max:255',
            'gender' => 'nullable|string|max:4',
            'company' => 'nullable|string|max:255',
            'company_address' => 'nullable|string',
            'phone' => 'nullable|string|max:64',
            'email' => 'nullable|string|max:255',
            'purpose' => 'nullable|string|max:255',
            'complaint' => 'nullable|string',
            'solution' => 'nullable|string',
            'violations_count' => 'nullable|integer|min:0',
        ]);

        $user = $request->user();
        // Kunci ke penempatan user: non-admin tidak bisa mengganti bidang/sub-bidang.
        $bidangId = $user->bidang_id ?: ($data['bidang_id'] ?? null);
        if ($user->default_sub_bidang_id) {
            $data['sub_bidang_id'] = $user->default_sub_bidang_id;
        }

        $title = $this->titleForBidang($bidangId, $data['report_date']);

        $report = DB::transaction(function () use ($user, $data, $bidangId, $title) {
            $report = Report::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'category_id' => $data['category_id'],
                    'report_date' => $data['report_date'],
                ],
                [
                    'bidang_id' => $bidangId,
                    'title' => $title,
                    'status' => 'draft',
                ]
            );
            $dirty = false;
            if (! $report->bidang_id && $bidangId) {
                $report->bidang_id = $bidangId;
                $dirty = true;
            }
            if ($report->title !== $title) {
                $report->title = $title;
                $dirty = true;
            }
            if (isset($data['violations_count'])) {
                $report->violations_count = (int) $data['violations_count'];
                $dirty = true;
            }
            if ($dirty) {
                $report->save();
            }
            return $report;
        });

        $itemData = collect($data)->only([
            'category_id',
            'time',
            'location',
            'notes',
            'sub_bidang_id',
            'loket_id',
            'jenis_layanan_id',
            'jumlah',
            'berkas_masuk',
            'perlu_perbaikan',
            'proses',
            'selesai',
            'nib',
            'applicant_name',
            'gender',
            'company',
            'company_address',
            'phone',
            'email',
            'purpose',
            'complaint',
            'solution',
        ])->toArray();
        $itemData['report_id'] = $report->id;
        // Petugas pelayanan: default ke user login bila tidak dipilih.
        $itemData['petugas_id'] = $data['petugas_id'] ?? $user->id;
        $itemData['jumlah'] = $data['jumlah'] ?? 1;
        $itemData['sort_order'] = ($report->items()->max('sort_order') ?? 0) + 1;

        $item = ReportItem::create($itemData);

        return response()->json(
            $item->load(['category', 'subBidang:id,name', 'loket:id,name', 'jenisLayanan:id,name', 'petugas:id,name,nip', 'photos', 'report:id,report_date,bidang_id,violations_count', 'report.bidang:id,name']),
            201
        );
    }

    public function update(Request $request, ReportItem $aktivita): JsonResponse
    {
        $this->authorizeAccess($request, $aktivita, write: true);

        $data = $request->validate([
            'category_id' => 'sometimes|exists:categories,id',
            'report_date' => 'sometimes|date',
            'petugas_id' => 'nullable|exists:users,id',
            'bidang_id' => 'nullable|exists:bidangs,id',
            'time' => 'nullable|date_format:H:i',
            'location' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'sub_bidang_id' => 'nullable|exists:sub_bidangs,id',
            'loket_id' => 'nullable|exists:lokets,id',
            'jenis_layanan_id' => 'nullable|exists:jenis_layanans,id',
            'jumlah' => 'nullable|integer|min:1',
            'berkas_masuk' => 'nullable|integer|min:0',
            'perlu_perbaikan' => 'nullable|integer|min:0',
            'proses' => 'nullable|integer|min:0',
            'selesai' => 'nullable|integer|min:0',
            'nib' => 'nullable|string|max:64',
            'applicant_name' => 'nullable|string|max:255',
            'gender' => 'nullable|string|max:4',
            'company' => 'nullable|string|max:255',
            'company_address' => 'nullable|string',
            'phone' => 'nullable|string|max:64',
            'email' => 'nullable|string|max:255',
            'purpose' => 'nullable|string|max:255',
            'complaint' => 'nullable|string',
            'solution' => 'nullable|string',
            'violations_count' => 'nullable|integer|min:0',
        ]);

        $aktivita->loadMissing('report');
        $currentReport = $aktivita->report;
        abort_unless($currentReport, 404, 'Laporan parent tidak ditemukan.');

        $currentDateStr = $currentReport->report_date instanceof \Illuminate\Support\Carbon
            ? $currentReport->report_date->format('Y-m-d')
            : substr((string) $currentReport->report_date, 0, 10);

        $newDateStr = isset($data['report_date'])
            ? \Illuminate\Support\Carbon::parse($data['report_date'])->format('Y-m-d')
            : $currentDateStr;

        $user = $request->user();
        // Kunci ke penempatan user: non-admin tidak bisa mengganti bidang/sub-bidang.
        if ($user->default_sub_bidang_id) {
            $data['sub_bidang_id'] = $user->default_sub_bidang_id;
        }

        $newCategoryId = (int) ($data['category_id'] ?? $aktivita->category_id);
        $newBidangId = $user->bidang_id ?: ($data['bidang_id'] ?? $currentReport->bidang_id);

        $newTitle = $this->titleForBidang($newBidangId, $newDateStr);

        if ($newDateStr !== $currentDateStr || $newCategoryId !== (int) $currentReport->category_id) {
            $target = Report::firstOrCreate(
                [
                    'user_id' => $currentReport->user_id,
                    'category_id' => $newCategoryId,
                    'report_date' => $newDateStr,
                ],
                [
                    'bidang_id' => $newBidangId,
                    'title' => $newTitle,
                    'status' => 'draft',
                ]
            );
            $targetDirty = false;
            if (! $target->bidang_id && $newBidangId) {
                $target->bidang_id = $newBidangId;
                $targetDirty = true;
            }
            if ($target->title !== $newTitle) {
                $target->title = $newTitle;
                $targetDirty = true;
            }
            if ($targetDirty) {
                $target->save();
            }
            $aktivita->report_id = $target->id;
            $aktivita->category_id = $newCategoryId;
        } else {
            $reportDirty = false;
            if ($currentReport->title !== $newTitle) {
                $currentReport->title = $newTitle;
                $reportDirty = true;
            }
            if (array_key_exists('bidang_id', $data) && (int) $currentReport->bidang_id !== (int) $newBidangId) {
                $currentReport->bidang_id = $newBidangId;
                $reportDirty = true;
            }
            if (array_key_exists('violations_count', $data)) {
                $currentReport->violations_count = (int) $data['violations_count'];
                $reportDirty = true;
            }
            if ($reportDirty) {
                $currentReport->save();
            }
        }

        $patch = collect($data)->only([
            'petugas_id',
            'time',
            'location',
            'notes',
            'sub_bidang_id',
            'loket_id',
            'jenis_layanan_id',
            'berkas_masuk',
            'perlu_perbaikan',
            'proses',
            'selesai',
            'nib',
            'applicant_name',
            'gender',
            'company',
            'company_address',
            'phone',
            'email',
            'purpose',
            'complaint',
            'solution',
        ])->toArray();
        if (isset($data['category_id'])) {
            $patch['category_id'] = $data['category_id'];
        }
        // Kolom NOT NULL (default 1) — hanya timpa bila dikirim nilai valid.
        if (array_key_exists('jumlah', $data) && $data['jumlah'] !== null) {
            $patch['jumlah'] = (int) $data['jumlah'];
        }
        $aktivita->fill($patch)->save();

        return response()->json(
            $aktivita->fresh()->load(['category', 'subBidang:id,name', 'loket:id,name', 'jenisLayanan:id,name', 'petugas:id,name,nip', 'photos', 'report:id,report_date,bidang_id,violations_count', 'report.bidang:id,name'])
        );
    }

    public function destroy(Request $request, ReportItem $aktivita): JsonResponse
    {
        $this->authorizeAccess($request, $aktivita, write: true);

        foreach ($aktivita->photos as $photo) {
            if ($photo->path) {
                Storage::disk(ReportItemPhoto::disk())->delete($photo->path);
            }
        }

        $reportId = $aktivita->report_id;
        $aktivita->delete();

        // cleanup empty parent report
        $remaining = ReportItem::where('report_id', $reportId)->count();
        if ($remaining === 0) {
            Report::where('id', $reportId)->delete();
        }

        return response()->json(['message' => 'deleted']);
    }

    public function uploadPhoto(Request $request, ReportItem $aktivita): JsonResponse
    {
        $this->authorizeAccess($request, $aktivita, write: true);

        $photo = $this->storeAttachment($request, $aktivita);

        return response()->json($photo, 201);
    }

    /**
     * Simpan lampiran: foto, file dokumen, atau link eksternal (mis. Google Drive).
     */
    protected function storeAttachment(Request $request, ReportItem $item): ReportItemPhoto
    {
        $request->validate([
            'photo' => 'nullable|file|max:20480|mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,zip,rar',
            'link' => 'nullable|url|max:1024',
            'link_name' => 'nullable|string|max:255',
        ]);
        abort_if(! $request->hasFile('photo') && ! $request->filled('link'), 422, 'Lampirkan file atau link.');

        $sort = ($item->photos()->max('sort_order') ?? 0) + 1;

        if ($request->filled('link')) {
            return ReportItemPhoto::create([
                'report_item_id' => $item->id,
                'link' => $request->string('link')->toString(),
                'original_name' => $request->string('link_name')->toString() ?: 'Tautan',
                'sort_order' => $sort,
            ]);
        }

        $file = $request->file('photo');
        $path = $file->store('reports/' . $item->report_id, ReportItemPhoto::disk());

        return ReportItemPhoto::create([
            'report_item_id' => $item->id,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'sort_order' => $sort,
        ]);
    }

    public function deletePhoto(Request $request, ReportItem $aktivita, ReportItemPhoto $photo): JsonResponse
    {
        $this->authorizeAccess($request, $aktivita, write: true);
        abort_unless($photo->report_item_id === $aktivita->id, 404);

        if ($photo->path) {
            Storage::disk(ReportItemPhoto::disk())->delete($photo->path);
        }
        $photo->delete();

        return response()->json(['message' => 'deleted']);
    }

    protected function authorizeAccess(Request $request, ReportItem $item, bool $write = false): void
    {
        $user = $request->user();
        $item->loadMissing('report:id,user_id,bidang_id');
        if ($user->isAdmin()) {
            return;
        }
        // Pemilik selalu boleh (baca & tulis).
        if ($item->report?->user_id === $user->id) {
            return;
        }
        // Non-pemilik hanya boleh MELIHAT bila item ada di unit/sub-bidangnya.
        if (! $write) {
            if ($user->default_sub_bidang_id) {
                if ((int) $item->sub_bidang_id === (int) $user->default_sub_bidang_id) {
                    return;
                }
            } elseif ($user->bidang_id && (int) $item->report?->bidang_id === (int) $user->bidang_id) {
                return;
            }
        }
        abort(403, 'Tidak diizinkan.');
    }

    protected function titleForBidang(?int $bidangId, string|\DateTimeInterface|null $date = null): string
    {
        $bidangName = $bidangId ? Bidang::where('id', $bidangId)->value('name') : null;
        $base = 'LAPORAN AKTIVITAS KINERJA ' . mb_strtoupper($bidangName ?: 'DPMPTSP');

        if (! $date) {
            return $base;
        }

        try {
            $dt = $date instanceof \DateTimeInterface
                ? \Illuminate\Support\Carbon::instance($date)
                : \Illuminate\Support\Carbon::parse($date);
        } catch (\Throwable $e) {
            return $base;
        }

        $months = [
            1 => 'JANUARI',
            2 => 'FEBRUARI',
            3 => 'MARET',
            4 => 'APRIL',
            5 => 'MEI',
            6 => 'JUNI',
            7 => 'JULI',
            8 => 'AGUSTUS',
            9 => 'SEPTEMBER',
            10 => 'OKTOBER',
            11 => 'NOVEMBER',
            12 => 'DESEMBER',
        ];

        return $base . ' ' . $dt->day . ' ' . $months[(int) $dt->month] . ' ' . $dt->year;
    }

    private const CATEGORY_SLUG = 'pengunjung-online-mpp';

    /** Pemetaan tipe API SSO -> nama jenis layanan tujuan. */
    private const CHANNELS = [
        'PROFIL' => 'WEB PROFIL',
        'VirtualMPP' => 'MPP Virtual',
    ];

    public function refreshPengunjungOnlineWebsite(): JsonResponse
    {
        $result = Artisan::call('sync:website');


        return response()->json([
            'message' => 'Sinkronisasi pengunjung online website berhasil dijalankan.',
            'output' => Artisan::output(),
            'exit_code' => $result,
        ]);
    }
}
