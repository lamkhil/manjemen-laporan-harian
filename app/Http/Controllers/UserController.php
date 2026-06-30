<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use App\Models\Loket;
use App\Models\SubBidang;
use App\Models\User;
use App\Support\Xlsx;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeManageMaster($request);

        $q = User::query()->with(['bidang:id,name', 'defaultSubBidang:id,name', 'defaultLoket:id,name'])->orderBy('name');
        $this->scopeQueryToUser($q, $request->user());

        if ($s = $request->string('search')->toString()) {
            $q->where(fn ($w) => $w->where('name', 'ilike', "%$s%")
                ->orWhere('nip', 'ilike', "%$s%")
                ->orWhere('email', 'ilike', "%$s%"));
        }
        if ($r = $request->string('role')->toString()) {
            $q->where('role', $r);
        }

        return response()->json($q->paginate((int) $request->integer('per_page', 25)));
    }

    /**
     * Daftar petugas untuk dipilih saat input aktivitas (boleh diakses semua user,
     * termasuk staff). Cakupan mengikuti penempatan unit user:
     * admin → semua; punya sub-bidang → petugas sub-bidang sama; punya bidang →
     * petugas bidang sama; selain itu → hanya dirinya. Pencarian by nama/NIP.
     */
    public function petugas(Request $request): JsonResponse
    {
        $me = $request->user();

        $q = User::query()
            ->select('id', 'name', 'nip', 'bidang_id', 'default_sub_bidang_id')
            ->orderBy('name');

        if (! $me->isAdmin()) {
            if ($me->default_sub_bidang_id) {
                $q->where('default_sub_bidang_id', $me->default_sub_bidang_id);
            } elseif ($me->bidang_id) {
                $q->where('bidang_id', $me->bidang_id);
            } else {
                $q->where('id', $me->id);
            }
        }

        if ($s = $request->string('search')->toString()) {
            $q->where(fn ($w) => $w->where('name', 'ilike', "%$s%")
                ->orWhere('nip', 'ilike', "%$s%"));
        }

        return response()->json($q->limit(500)->get());
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeManageMaster($request);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'nip' => 'required|string|max:32',
            'email' => 'nullable|email|max:255',
            'password' => 'nullable|string|min:6',
            'role' => 'required|in:admin,koordinator_bidang,koordinator_subbidang,staff',
            'bidang_id' => ['nullable', 'exists:bidangs,id', Rule::requiredIf(fn () => in_array($request->input('role'), ['staff', 'koordinator_bidang', 'koordinator_subbidang'], true))],
            'default_sub_bidang_id' => ['nullable', 'exists:sub_bidangs,id', Rule::requiredIf(fn () => $request->input('role') === 'koordinator_subbidang')],
            'default_loket_id' => 'nullable|exists:lokets,id',
        ]);

        // Koordinator: paksa cakupan & peran ke unit mereka sendiri.
        $data = $this->forceScope($request->user(), $data);

        // Upsert by NIP: jika pegawai sudah ada, cukup pindahkan/atur unitnya sesuai input baru.
        $existing = User::where('nip', $data['nip'])->first();
        if ($existing) {
            $existing->update([
                'name' => $data['name'],
                'bidang_id' => $data['bidang_id'] ?? null,
                'default_sub_bidang_id' => $data['default_sub_bidang_id'] ?? null,
                'default_loket_id' => $data['default_loket_id'] ?? null,
            ]);

            return response()->json(
                $existing->fresh()->load(['bidang:id,name', 'defaultSubBidang:id,name', 'defaultLoket:id,name']),
            );
        }

        // Pegawai baru wajib password & email unik (bila diisi).
        abort_if(empty($data['password']), 422, 'Password wajib diisi untuk pegawai baru.');
        if (! empty($data['email']) && User::where('email', $data['email'])->exists()) {
            abort(422, 'Email sudah dipakai pegawai lain.');
        }

        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        return response()->json($user->load(['bidang:id,name', 'defaultSubBidang:id,name', 'defaultLoket:id,name']), 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->authorizeManageMaster($request);
        $this->assertCanManageUser($request->user(), $user);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'nip' => 'sometimes|string|max:32|unique:users,nip,' . $user->id,
            'email' => 'nullable|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:6',
            'role' => 'sometimes|in:admin,koordinator_bidang,koordinator_subbidang,staff',
            'bidang_id' => ['nullable', 'exists:bidangs,id', Rule::requiredIf(fn () => in_array($request->input('role'), ['staff', 'koordinator_bidang', 'koordinator_subbidang'], true))],
            'default_sub_bidang_id' => ['nullable', 'exists:sub_bidangs,id', Rule::requiredIf(fn () => $request->input('role') === 'koordinator_subbidang')],
            'default_loket_id' => 'nullable|exists:lokets,id',
        ]);

        $data = $this->forceScope($request->user(), $data);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        return response()->json($user->fresh()->load(['bidang:id,name', 'defaultSubBidang:id,name', 'defaultLoket:id,name']));
    }

    /** Batasi daftar pegawai ke unit koordinator (admin melihat semua). */
    protected function scopeQueryToUser($q, User $me): void
    {
        if ($me->isAdmin()) {
            return;
        }
        if ($me->isKoordinatorSubbidang()) {
            $q->where('default_sub_bidang_id', $me->default_sub_bidang_id);
        } elseif ($me->isKoordinatorBidang()) {
            $q->where('bidang_id', $me->bidang_id);
        } else {
            $q->whereRaw('1 = 0');
        }
    }

    /** Koordinator: paksa cakupan & peran sesuai unitnya. Admin bebas. */
    protected function forceScope(User $me, array $data): array
    {
        if ($me->isAdmin()) {
            return $data;
        }
        // Koordinator tidak boleh membuat admin/koordinator lain.
        $data['role'] = 'staff';
        if ($me->isKoordinatorSubbidang()) {
            $data['bidang_id'] = $me->bidang_id;
            $data['default_sub_bidang_id'] = $me->default_sub_bidang_id;
        } elseif ($me->isKoordinatorBidang()) {
            $data['bidang_id'] = $me->bidang_id;
            // Sub-bidang (jika dipilih) wajib milik bidang koordinator.
            if (! empty($data['default_sub_bidang_id'])) {
                $sub = \App\Models\SubBidang::find($data['default_sub_bidang_id']);
                if (! $sub || $sub->bidang_id !== $me->bidang_id) {
                    $data['default_sub_bidang_id'] = null;
                }
            }
        }

        return $data;
    }

    protected function assertCanManageUser(User $me, User $user): void
    {
        if ($me->isAdmin()) {
            return;
        }
        if ($me->isKoordinatorSubbidang()) {
            abort_unless($user->default_sub_bidang_id === $me->default_sub_bidang_id, 403, 'Pegawai di luar sub-bidang Anda.');

            return;
        }
        if ($me->isKoordinatorBidang()) {
            abort_unless($user->bidang_id === $me->bidang_id, 403, 'Pegawai di luar bidang Anda.');

            return;
        }
        abort(403);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorizeAdmin($request);
        abort_if($user->id === $request->user()->id, 422, 'Tidak bisa menghapus akun sendiri.');

        $user->delete();

        return response()->json(['message' => 'deleted']);
    }

    public function import(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:4096',
        ]);

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $rows = in_array($ext, ['xlsx', 'xls'], true)
            ? Xlsx::read($file->getRealPath())
            : $this->readCsvRows($file->getRealPath());

        return response()->json($this->processUserRows($rows));
    }

    /** Baca CSV menjadi array baris (array of arrays). */
    private function readCsvRows(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'r');
        if (! $handle) {
            return $rows;
        }
        while (($cols = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $rows[] = $cols;
        }
        fclose($handle);

        return $rows;
    }

    /** Proses baris impor pegawai (sumber CSV/Excel sama). Baris 1 = header. */
    private function processUserRows(array $rows): array
    {
        // Peta nama → entitas (case-insensitive) untuk me-resolve unit.
        $bidangByName = Bidang::all()->keyBy(fn ($b) => mb_strtolower(trim($b->name)));
        $subByName = SubBidang::all()->keyBy(fn ($s) => mb_strtolower(trim($s->name)));
        $allLokets = Loket::all();

        $headers = null;
        $created = 0;
        $updated = 0;
        $errors = [];
        $row = 0;

        foreach ($rows as $cols) {
            $row++;
            $cols = array_values((array) $cols);

            if ($row === 1) {
                $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $cols);
                continue;
            }

            if (count(array_filter($cols, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }

            $data = [];
            foreach (($headers ?? []) as $i => $h) {
                $data[$h] = isset($cols[$i]) ? trim((string) $cols[$i]) : null;
            }

            try {
                $nip = preg_replace('/\s+/', '', (string) ($data['nip'] ?? $data['nik'] ?? ''));
                $name = $data['nama'] ?? $data['name'] ?? null;
                $password = $data['password'] ?? null;
                $role = strtolower($data['role'] ?? 'staff');
                $email = $data['email'] ?? null;

                if (! $nip || ! $name || ! $password) {
                    throw new \RuntimeException('NIP/NIK, Nama, dan Password wajib diisi.');
                }

                $allowedRoles = ['admin', 'koordinator_bidang', 'koordinator_subbidang', 'staff'];
                $role = in_array($role, $allowedRoles, true) ? $role : 'staff';

                // Resolve unit dari nama (Bidang / Default Sub Bidang / Default Loket).
                $bidangName = $data['bidang'] ?? $data['unit'] ?? null;
                $subName = $data['default sub bidang'] ?? $data['default_sub_bidang'] ?? $data['sub bidang'] ?? $data['sub_bidang'] ?? null;
                $loketName = $data['default loket'] ?? $data['default_loket'] ?? $data['loket'] ?? null;

                $bidangId = null;
                $subId = null;
                $loketId = null;

                if ($subName) {
                    $sub = $subByName->get(mb_strtolower($subName));
                    if (! $sub) {
                        throw new \RuntimeException("Sub Bidang \"$subName\" tidak ditemukan.");
                    }
                    $subId = $sub->id;
                    $bidangId = $sub->bidang_id; // sub menentukan bidang induk
                } elseif ($bidangName) {
                    $bidang = $bidangByName->get(mb_strtolower($bidangName));
                    if (! $bidang) {
                        throw new \RuntimeException("Bidang \"$bidangName\" tidak ditemukan.");
                    }
                    $bidangId = $bidang->id;
                }

                if ($loketName) {
                    $loket = $allLokets->first(fn ($l) => mb_strtolower(trim($l->name)) === mb_strtolower($loketName)
                        && (! $subId || $l->sub_bidang_id === $subId));
                    if (! $loket) {
                        throw new \RuntimeException("Loket \"$loketName\" tidak ditemukan.");
                    }
                    $loketId = $loket->id;
                }

                // Validasi cakupan sesuai aturan form.
                if ($role !== 'admin' && ! $bidangId) {
                    throw new \RuntimeException('Bidang wajib diisi untuk non-admin.');
                }
                if ($role === 'koordinator_subbidang' && ! $subId) {
                    throw new \RuntimeException('Default Sub Bidang wajib untuk koordinator sub bidang.');
                }

                $payload = [
                    'name' => $name,
                    'email' => $email ?: null,
                    'role' => $role,
                    'password' => Hash::make($password),
                    'bidang_id' => $bidangId,
                    'default_sub_bidang_id' => $subId,
                    'default_loket_id' => $loketId,
                ];

                $existing = User::where('nip', $nip)->first();
                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    User::create(array_merge($payload, ['nip' => $nip]));
                    $created++;
                }
            } catch (\Throwable $e) {
                $errors[] = "Baris $row: " . $e->getMessage();
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
            'total_processed' => $created + $updated,
        ];
    }

    /** Template impor pegawai (.xlsx) lengkap dengan sheet master Bidang/Sub Bidang/Loket. */
    public function template(): Response
    {
        $this->authorizeManageMaster(request());

        $pegawai = [
            ['nip', 'nama', 'email', 'password', 'role', 'bidang', 'default_sub_bidang', 'default_loket'],
            ['198001012005011001', 'Budi Hartono', 'budi@contoh.id', 'password123', 'admin', '', '', ''],
            ['198505152010012003', 'Siti Rahayu', 'siti@contoh.id', 'password123', 'koordinator_bidang', 'PTSP', '', ''],
            ['199003202012011004', 'Ahmad Yusuf', '', 'password123', 'koordinator_subbidang', 'PTSP', 'PTSP Pusat', ''],
            ['3578012345678901', 'Dewi Lestari', 'dewi@contoh.id', 'password123', 'staff', 'PTSP', 'PTSP Timur', 'Loket CS'],
        ];

        $masterBidang = [['Nama Bidang']];
        foreach (Bidang::orderBy('name')->pluck('name') as $n) {
            $masterBidang[] = [$n];
        }

        $masterSub = [['Sub Bidang', 'Bidang Induk']];
        foreach (SubBidang::with('bidang:id,name')->orderBy('name')->get() as $s) {
            $masterSub[] = [$s->name, $s->bidang?->name ?? ''];
        }

        $masterLoket = [['Loket', 'Sub Bidang']];
        foreach (Loket::with('subBidang:id,name')->orderBy('name')->get() as $l) {
            $masterLoket[] = [$l->name, $l->subBidang?->name ?? ''];
        }

        $bin = Xlsx::build([
            'Pegawai' => $pegawai,
            'Master Bidang' => $masterBidang,
            'Master Sub Bidang' => $masterSub,
            'Master Loket' => $masterLoket,
        ]);

        return response($bin, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template-impor-pegawai.xlsx"',
        ]);
    }

    public function exampleCsv(): StreamedResponse
    {
        $csv = "nip,nama,email,password,role,bidang,default_sub_bidang,default_loket\n"
            . "198001012005011001,Budi Hartono,budi@dpmptsp-surabaya.my.id,password123,admin,,,\n"
            . "198505152010012003,Siti Rahayu,siti@dpmptsp-surabaya.my.id,password123,koordinator_bidang,PTSP,,\n"
            . "199003202012011004,Ahmad Yusuf,,password123,koordinator_subbidang,PTSP,PTSP Pusat,\n"
            . "3578012345678901,Dewi Lestari,dewi@dpmptsp-surabaya.my.id,password123,staff,PTSP,PTSP Timur,Loket CS\n";

        return response()->streamDownload(
            fn () => print($csv),
            'contoh-import-pegawai.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }
}
