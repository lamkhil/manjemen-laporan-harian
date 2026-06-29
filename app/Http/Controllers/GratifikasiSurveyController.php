<?php

namespace App\Http\Controllers;

use App\Models\GratifikasiSurvey;
use App\Models\SubBidang;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class GratifikasiSurveyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $q = GratifikasiSurvey::query()
            ->visibleTo($user)
            ->with([
                'user:id,name',
                'bidang:id,name',
                'subBidang:id,name',
            ])
            ->orderByDesc('survey_date')
            ->orderByDesc('id');

        if ($from = $request->date('from')) {
            $q->whereDate('survey_date', '>=', $from);
        }
        if ($to = $request->date('to')) {
            $q->whereDate('survey_date', '<=', $to);
        }
        if ($request->filled('ada_gratifikasi')) {
            $q->where('ada_gratifikasi', $request->boolean('ada_gratifikasi'));
        }
        if ($s = $request->string('search')->toString()) {
            $q->where(function ($w) use ($s) {
                $w->where('pemberi', 'ilike', "%$s%")
                    ->orWhere('pemberi_nama', 'ilike', "%$s%")
                    ->orWhere('bentuk', 'ilike', "%$s%")
                    ->orWhere('uraian', 'ilike', "%$s%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'ilike', "%$s%"));
            });
        }

        $perPage = max(1, min((int) $request->integer('per_page', 25), 100));

        return response()->json($q->paginate($perPage));
    }

    /**
     * Status kepatuhan mingguan untuk user saat ini.
     * Wajib mengisi mulai Jumat (dayOfWeekIso >= 5) bila belum ada survei pekan ini.
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $weekStart = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $weekEnd = Carbon::now()->endOfWeek(Carbon::SUNDAY);

        // Admin dikecualikan dari proses pengisian survei (tidak wajib, tanpa pop-up).
        if ($user->isAdmin()) {
            return response()->json([
                'exempt' => true,
                'has_filled' => true,
                'required' => false,
                'week_start' => $weekStart->toDateString(),
                'week_end' => $weekEnd->toDateString(),
                'today' => Carbon::now()->toDateString(),
                'day_of_week' => Carbon::now()->dayOfWeekIso,
            ]);
        }

        $hasFilled = GratifikasiSurvey::where('user_id', $user->id)
            ->whereDate('period_week', $weekStart->toDateString())
            ->exists();

        return response()->json([
            'exempt' => false,
            'has_filled' => $hasFilled,
            'required' => (Carbon::now()->dayOfWeekIso >= 5) && ! $hasFilled,
            'week_start' => $weekStart->toDateString(),
            'week_end' => $weekEnd->toDateString(),
            'today' => Carbon::now()->toDateString(),
            'day_of_week' => Carbon::now()->dayOfWeekIso,
        ]);
    }

    /**
     * Rekap agregat survei — ter-scope per peran (visibleTo) & difilter periode (survey_date).
     */
    public function rekap(Request $request): JsonResponse
    {
        return response()->json($this->buildRekap(
            $request->user(),
            $request->date('from'),
            $request->date('to'),
        ));
    }

    /**
     * Unduh rekap dalam bentuk PDF: ringkasan sesuai tampilan + daftar detail di bawahnya.
     */
    public function rekapPdf(Request $request): Response
    {
        $user = $request->user();
        $from = $request->date('from');
        $to = $request->date('to');

        $agg = $this->buildRekap($user, $from, $to);

        $detailQ = GratifikasiSurvey::query()->visibleTo($user)
            ->with(['user:id,name', 'bidang:id,name', 'subBidang:id,name'])
            ->orderByDesc('survey_date')
            ->orderByDesc('id');
        if ($from) {
            $detailQ->whereDate('survey_date', '>=', $from);
        }
        if ($to) {
            $detailQ->whereDate('survey_date', '<=', $to);
        }

        $detailTotal = (clone $detailQ)->count();
        $cap = 1500; // Batas baris agar PDF tetap ringan.
        $detail = $detailQ->limit($cap)->get();

        $data = [
            'agg' => $agg,
            'detail' => $detail,
            'detail_total' => $detailTotal,
            'detail_cap' => $cap,
            'period_label' => $this->periodLabel($from, $to),
            'scope_label' => $this->scopeLabel($user),
            'generated_at' => Carbon::now()->locale('id')->translatedFormat('d F Y H:i'),
        ];

        $pdf = Pdf::loadView('pdf.gratifikasi_rekap', $data)
            ->setPaper('a4', 'landscape')
            ->setOption(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true, 'dpi' => 110]);

        $f = $from?->format('Ymd');
        $t = $to?->format('Ymd');
        $name = ($f && $f === $t) ? "rekap-gratifikasi-$f.pdf" : 'rekap-gratifikasi-' . ($f ?: 'awal') . '-sd-' . ($t ?: 'kini') . '.pdf';

        return $pdf->stream($name);
    }

    protected function periodLabel($from, $to): string
    {
        if (! $from && ! $to) {
            return 'Semua Periode';
        }
        $f = $from ? Carbon::parse($from)->locale('id')->translatedFormat('d F Y') : '…';
        $t = $to ? Carbon::parse($to)->locale('id')->translatedFormat('d F Y') : '…';

        return $f === $t ? $f : "$f s.d. $t";
    }

    protected function scopeLabel($user): string
    {
        if ($user->isAdmin()) {
            return 'Seluruh Pegawai';
        }
        if ($user->isKoordinatorBidang()) {
            return 'Bidang ' . (optional($user->bidang)->name ?: '-');
        }
        if ($user->isKoordinatorSubbidang()) {
            return 'Sub Bidang ' . (optional($user->defaultSubBidang)->name ?: '-');
        }

        return $user->name;
    }

    /**
     * Membangun agregat rekap (dipakai bersama endpoint JSON & PDF).
     */
    protected function buildRekap($user, $from, $to): array
    {
        $base = GratifikasiSurvey::query()->visibleTo($user);
        if ($from) {
            $base->whereDate('survey_date', '>=', $from);
        }
        if ($to) {
            $base->whereDate('survey_date', '<=', $to);
        }

        $total = (clone $base)->count();
        $totalAda = (clone $base)->where('ada_gratifikasi', true)->count();
        $totalTidak = $total - $totalAda;

        $ada = (clone $base)->where('ada_gratifikasi', true);

        $group = fn ($column) => (clone $ada)
            ->whereNotNull($column)
            ->selectRaw("$column as name, count(*) as total")
            ->groupBy($column)
            ->orderByDesc('total')
            ->get();

        $byPelaporan = (clone $ada)
            ->selectRaw("CASE WHEN sudah_dilaporkan THEN 'Sudah dilaporkan' ELSE 'Belum dilaporkan' END as name, count(*) as total")
            ->groupBy('sudah_dilaporkan')
            ->get();

        $byBidang = (clone $base)
            ->join('bidangs', 'gratifikasi_surveys.bidang_id', '=', 'bidangs.id')
            ->selectRaw('bidangs.name as name, count(*) as total')
            ->groupBy('bidangs.id', 'bidangs.name')
            ->orderByDesc('total')
            ->get();

        $bySubBidang = (clone $base)
            ->join('sub_bidangs', 'gratifikasi_surveys.sub_bidang_id', '=', 'sub_bidangs.id')
            ->selectRaw('sub_bidangs.name as name, count(*) as total')
            ->groupBy('sub_bidangs.id', 'sub_bidangs.name')
            ->orderByDesc('total')
            ->get();

        // Kepatuhan pengisian pekan ini (pegawai non-admin dalam scope).
        $weekStart = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $usersQ = User::query()->where('role', '!=', 'admin');
        if ($user->isKoordinatorSubbidang() && $user->default_sub_bidang_id) {
            $usersQ->where('default_sub_bidang_id', $user->default_sub_bidang_id);
        } elseif ($user->isKoordinatorBidang() && $user->bidang_id) {
            $usersQ->where('bidang_id', $user->bidang_id);
        } elseif (! $user->isAdmin()) {
            $usersQ->where('id', $user->id);
        }
        $eligibleIds = (clone $usersQ)->pluck('id');
        $eligible = $eligibleIds->count();
        $sudahIsi = GratifikasiSurvey::whereDate('period_week', $weekStart->toDateString())
            ->whereIn('user_id', $eligibleIds)
            ->distinct('user_id')
            ->count('user_id');
        $belumIsi = max(0, $eligible - $sudahIsi);

        return [
            'total_surveys' => $total,
            'total_ada' => $totalAda,
            'total_tidak' => $totalTidak,
            'pct_ada' => $total ? (int) round($totalAda / $total * 100) : 0,
            'compliance' => [
                'eligible' => $eligible,
                'sudah_isi' => $sudahIsi,
                'belum_isi' => $belumIsi,
                'pct_patuh' => $eligible ? (int) round($sudahIsi / $eligible * 100) : 0,
                'week_start' => $weekStart->toDateString(),
                'week_end' => Carbon::now()->endOfWeek(Carbon::SUNDAY)->toDateString(),
            ],
            'by_bentuk' => $group('bentuk'),
            'by_pemberi' => $group('pemberi'),
            'by_tujuan' => $group('tujuan'),
            'by_nilai' => $group('nilai_perkiraan'),
            'by_pelaporan' => $byPelaporan,
            'by_bidang' => $byBidang,
            'by_sub_bidang' => $bySubBidang,
        ];
    }

    public function show(Request $request, GratifikasiSurvey $gratifikasi_survey): JsonResponse
    {
        $this->authorizeView($request, $gratifikasi_survey);

        return response()->json(
            $gratifikasi_survey->load(['user:id,name', 'bidang:id,name', 'subBidang:id,name'])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validateData($request);
        $user = $request->user();

        $surveyDate = Carbon::parse($data['survey_date'] ?? Carbon::now());

        // Penempatan diambil dari profil pegawai (tidak bisa dipalsukan dari klien).
        $subBidangId = $user->default_sub_bidang_id;
        $bidangId = $user->bidang_id;
        if (! $bidangId && $subBidangId) {
            $bidangId = SubBidang::where('id', $subBidangId)->value('bidang_id');
        }

        $payload = $this->cleanPayload($data);
        $payload['user_id'] = $user->id;
        $payload['bidang_id'] = $bidangId;
        $payload['sub_bidang_id'] = $subBidangId;
        $payload['survey_date'] = $surveyDate->toDateString();
        $payload['period_week'] = $surveyDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString();

        $survey = GratifikasiSurvey::create($payload);

        return response()->json(
            $survey->load(['user:id,name', 'bidang:id,name', 'subBidang:id,name']),
            201
        );
    }

    public function update(Request $request, GratifikasiSurvey $gratifikasi_survey): JsonResponse
    {
        $this->authorizeManage($request, $gratifikasi_survey);

        $data = $this->validateData($request);
        $payload = $this->cleanPayload($data);

        if (! empty($data['survey_date'])) {
            $surveyDate = Carbon::parse($data['survey_date']);
            $payload['survey_date'] = $surveyDate->toDateString();
            $payload['period_week'] = $surveyDate->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        }

        $gratifikasi_survey->fill($payload)->save();

        return response()->json(
            $gratifikasi_survey->fresh()->load(['user:id,name', 'bidang:id,name', 'subBidang:id,name'])
        );
    }

    public function destroy(Request $request, GratifikasiSurvey $gratifikasi_survey): JsonResponse
    {
        $this->authorizeManage($request, $gratifikasi_survey);

        $gratifikasi_survey->delete();

        return response()->json(['message' => 'deleted']);
    }

    /**
     * Aturan validasi dibangun kondisional sesuai jawaban Q1 (ada_gratifikasi)
     * & Q7 (sudah_dilaporkan) agar field cabang wajib hanya saat relevan.
     */
    protected function validateData(Request $request): array
    {
        $ada = $request->boolean('ada_gratifikasi');
        $reported = $request->boolean('sudah_dilaporkan');

        $rules = [
            'ada_gratifikasi' => 'required|boolean',
            'survey_date' => 'nullable|date',
        ];

        if ($ada) {
            $rules += [
                'frekuensi' => 'required|string|max:255',
                'bentuk' => 'required|string|max:255',
                'bentuk_lain' => 'nullable|string|max:255',
                'pemberi' => 'required|string|max:255',
                'pemberi_lain' => 'nullable|string|max:255',
                'pemberi_nama' => 'nullable|string|max:255',
                'tujuan' => 'required|string|max:255',
                'tujuan_lain' => 'nullable|string|max:255',
                'nilai_perkiraan' => 'required|string|max:255',
                'sudah_dilaporkan' => 'required|boolean',
                // Detail opsional (pelengkap).
                'nilai' => 'nullable|integer|min:0',
                'hubungan' => 'nullable|string|max:255',
                'lokasi' => 'nullable|string|max:255',
                'tanggal_penerimaan' => 'nullable|date',
                'uraian' => 'nullable|string',
                'saran' => 'nullable|string',
            ];

            if ($reported) {
                $rules += [
                    'dilaporkan_kepada' => 'required|string|max:255',
                    'dilaporkan_kepada_lain' => 'nullable|string|max:255',
                    'waktu_pelaporan' => 'required|string|max:255',
                ];
            } else {
                $rules += [
                    'alasan_belum_lapor' => 'required|string|max:255',
                    'alasan_belum_lapor_lain' => 'nullable|string|max:255',
                    'status_pemberian' => 'required|string|max:255',
                ];
            }
        }

        return $request->validate($rules);
    }

    /**
     * Susun payload kolom sesuai cabang jawaban. Bila "tidak ada gratifikasi",
     * seluruh rincian dikosongkan. `*_lain` hanya disimpan saat memilih "Lainnya".
     */
    protected function cleanPayload(array $data): array
    {
        $detailFields = [
            'frekuensi', 'bentuk', 'bentuk_lain', 'pemberi', 'pemberi_lain', 'pemberi_nama',
            'tujuan', 'tujuan_lain', 'nilai_perkiraan', 'sudah_dilaporkan',
            'dilaporkan_kepada', 'dilaporkan_kepada_lain', 'waktu_pelaporan',
            'alasan_belum_lapor', 'alasan_belum_lapor_lain', 'status_pemberian', 'saran',
            'nilai', 'hubungan', 'lokasi', 'tanggal_penerimaan', 'uraian',
        ];

        $ada = (bool) ($data['ada_gratifikasi'] ?? false);
        if (! $ada) {
            return array_merge(array_fill_keys($detailFields, null), ['ada_gratifikasi' => false]);
        }

        $lain = fn ($enum, $val) => ($data[$enum] ?? null) === 'Lainnya' ? ($data[$val] ?? null) : null;
        $reported = (bool) ($data['sudah_dilaporkan'] ?? false);

        $payload = [
            'ada_gratifikasi' => true,
            'frekuensi' => $data['frekuensi'] ?? null,
            'bentuk' => $data['bentuk'] ?? null,
            'bentuk_lain' => $lain('bentuk', 'bentuk_lain'),
            'pemberi' => $data['pemberi'] ?? null,
            'pemberi_lain' => $lain('pemberi', 'pemberi_lain'),
            'pemberi_nama' => $data['pemberi_nama'] ?? null,
            'tujuan' => $data['tujuan'] ?? null,
            'tujuan_lain' => $lain('tujuan', 'tujuan_lain'),
            'nilai_perkiraan' => $data['nilai_perkiraan'] ?? null,
            'sudah_dilaporkan' => $reported,
            // Cabang pelaporan — default null, diisi sesuai Q7.
            'dilaporkan_kepada' => null,
            'dilaporkan_kepada_lain' => null,
            'waktu_pelaporan' => null,
            'alasan_belum_lapor' => null,
            'alasan_belum_lapor_lain' => null,
            'status_pemberian' => null,
            // Detail opsional.
            'nilai' => $data['nilai'] ?? null,
            'hubungan' => $data['hubungan'] ?? null,
            'lokasi' => $data['lokasi'] ?? null,
            'tanggal_penerimaan' => $data['tanggal_penerimaan'] ?? null,
            'uraian' => $data['uraian'] ?? null,
            'saran' => $data['saran'] ?? null,
        ];

        if ($reported) {
            $payload['dilaporkan_kepada'] = $data['dilaporkan_kepada'] ?? null;
            $payload['dilaporkan_kepada_lain'] = $lain('dilaporkan_kepada', 'dilaporkan_kepada_lain');
            $payload['waktu_pelaporan'] = $data['waktu_pelaporan'] ?? null;
        } else {
            $payload['alasan_belum_lapor'] = $data['alasan_belum_lapor'] ?? null;
            $payload['alasan_belum_lapor_lain'] = $lain('alasan_belum_lapor', 'alasan_belum_lapor_lain');
            $payload['status_pemberian'] = $data['status_pemberian'] ?? null;
        }

        return $payload;
    }

    protected function authorizeView(Request $request, GratifikasiSurvey $survey): void
    {
        $user = $request->user();
        $allowed = GratifikasiSurvey::whereKey($survey->id)->visibleTo($user)->exists();
        abort_unless($allowed, 403, 'Tidak diizinkan.');
    }

    /**
     * Hanya pemilik atau admin yang boleh mengubah/menghapus.
     */
    protected function authorizeManage(Request $request, GratifikasiSurvey $survey): void
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || $survey->user_id === $user->id, 403, 'Tidak diizinkan.');
    }
}
