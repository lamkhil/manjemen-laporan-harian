# Laporan Harian — DPMPTSP Kota Surabaya

Aplikasi web untuk pencatatan **aktivitas/laporan harian pegawai** di lingkungan Dinas Penanaman Modal dan Pelayanan Terpadu Satu Pintu (DPMPTSP) Kota Surabaya. Pegawai mencatat aktivitas pelayanan harian (lengkap dengan kategori, lokasi, loket, jenis layanan, dan foto dokumentasi), lalu pimpinan dapat memantau ringkasan di dashboard serta mengunduh rekapitulasi dalam bentuk PDF.

## Fitur

- **Login dengan NIP/NIK** — autentikasi token (Laravel Sanctum)
- **Aktivitas harian** — catat aktivitas per tanggal, kategori, lokasi, loket, dan jenis layanan; unggah foto dokumentasi
- **Dashboard** — ringkasan statistik aktivitas
- **Rekap PDF** — unduh/preview laporan per aktivitas, rekap harian gabungan, dan rekap per bidang (dompdf)
- **Master data** (khusus admin) — kelola Kategori, Bidang, Jenis Layanan, Lokasi, Loket
- **Manajemen pegawai** (khusus admin) — CRUD pegawai + impor massal dari CSV (template tersedia di aplikasi)
- **Dua peran**: `admin` (melihat semua data + kelola master) dan `user` (hanya data miliknya)

## Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13 (PHP 8.3+), Laravel Sanctum, barryvdh/laravel-dompdf, intervention/image |
| Frontend | React 18 + React Router 6 (SPA, menyatu di Laravel via Vite), Tailwind CSS 3, axios |
| Database | PostgreSQL |
| Build | Vite 5 + laravel-vite-plugin |

Frontend dan backend berada dalam **satu aplikasi Laravel** — source React ada di `resources/js/`, di-serve lewat satu Blade view (`resources/views/app.blade.php`) dengan catch-all route, dan memanggil API di `/api/*` (same-origin, tanpa CORS).

## Instalasi

### Opsi A — Docker (sekali jalan, tanpa install apa pun)

Hanya butuh Docker. Database PostgreSQL, PHP, build frontend, migrasi, dan seeding semuanya otomatis:

```bash
git clone <url-repo> laporan-harian
cd laporan-harian
docker compose up -d --build
```

Buka **http://localhost:8000** dan login dengan akun default (lihat tabel di bawah).

Konfigurasi opsional lewat environment variable:

```bash
APP_PORT=8080 DB_PASSWORD=rahasia-kuat docker compose up -d --build
```

| Variabel | Default | Keterangan |
|---|---|---|
| `APP_PORT` | `8000` | Port aplikasi di host |
| `DB_PASSWORD` | `laporan-harian-secret` | Password PostgreSQL (ganti di production!) |

Data database dan file foto tersimpan di Docker volume (`db-data`, `app-storage`) — aman saat container dibuat ulang. Perintah berguna:

```bash
docker compose logs -f app      # lihat log aplikasi
docker compose down             # stop (data tetap tersimpan)
docker compose down -v          # stop + hapus semua data
```

### Opsi B — Manual

#### Prasyarat

- PHP ≥ 8.3 (ekstensi: pdo_pgsql, gd/imagick, mbstring, zip)
- Composer 2
- Node.js ≥ 20 + npm
- PostgreSQL ≥ 14

#### Langkah

```bash
# 1. Clone & masuk ke direktori proyek
git clone <url-repo> laporan-harian
cd laporan-harian

# 2. Install dependensi
composer install
npm install

# 3. Konfigurasi environment
cp .env.example .env
php artisan key:generate
```

Edit `.env`, sesuaikan minimal bagian berikut:

```env
APP_NAME="Laporan Harian"
APP_URL=http://localhost:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=laporan-harian
DB_USERNAME=postgres
DB_PASSWORD=rahasia

# CORS: kosong = hanya same-origin (default).
# Isi daftar origin dipisah koma, atau * untuk terbuka penuh.
CORS_ALLOWED_ORIGINS=
```

```bash
# 4. Buat database (sesuaikan nama dengan .env), lalu migrasi + data awal
php artisan migrate --seed

# 5. Symlink storage (untuk foto dokumentasi)
php artisan storage:link

# 6. Build aset frontend
npm run build
```

#### Menjalankan (development)

```bash
composer run dev
```

Perintah ini menjalankan sekaligus: web server (`php artisan serve`), queue listener, log viewer (pail), dan Vite dev server (hot reload React). Buka **http://localhost:8000**.

Alternatif manual: jalankan `php artisan serve` dan `npm run dev` di dua terminal terpisah.

#### Deploy (production, tanpa Docker)

1. Set `APP_ENV=production` dan `APP_DEBUG=false` di `.env`
2. `composer install --no-dev --optimize-autoloader`
3. `npm install && npm run build`
4. `php artisan migrate --force`
5. `php artisan optimize` (cache config, route, view)
6. Arahkan document root web server (nginx/Apache) ke folder `public/`

## Akun Default (hasil seeder)

| Peran | NIP (username) | Password |
|---|---|---|
| Admin | `admin` | `admin` |
| User | `198505152010012003` | `user123` |

> ⚠️ **Segera ganti password akun default setelah instalasi di production.**

## Panduan Penggunaan

### Login

Buka aplikasi, masukkan **NIP/NIK** dan password. Setelah login, Anda diarahkan ke halaman **Aktivitas**.

### Mencatat aktivitas harian (semua pegawai)

1. Buka menu **✏️ Aktivitas** → klik **Tambah**
2. Isi tanggal, pilih **Kategori** aktivitas; untuk kategori pelayanan, pilih juga **Lokasi**, **Loket**, dan **Jenis Layanan**
3. Tulis uraian aktivitas, lalu **unggah foto dokumentasi** bila ada
4. Simpan — aktivitas tampil di daftar dan bisa diedit/dihapus kembali

### Dashboard & rekap PDF

- **📊 Dashboard** — ringkasan jumlah aktivitas
- Dari halaman **Aktivitas**, gunakan tombol rekap untuk mengunduh **PDF rekap harian** (semua bidang atau per bidang) berdasarkan tanggal yang dipilih
- Setiap laporan individual juga bisa diunduh/preview sebagai PDF

### Menu admin

Hanya tampil untuk pengguna dengan peran `admin`:

| Menu | Fungsi |
|---|---|
| 🏷️ Kategori | Kelola kategori aktivitas (termasuk penanda *pelayanan* dan *pelanggaran*) |
| 🏛️ Bidang | Kelola bidang/unit organisasi |
| 🛎️ Jenis Layanan | Kelola jenis layanan per bidang |
| 📍 Lokasi & 🪟 Loket | Kelola lokasi pelayanan dan loketnya |
| 👥 Pegawai | Tambah/edit/hapus pegawai, atau **impor CSV** (unduh contoh template dari halaman ini) |

Admin juga dapat melihat **aktivitas seluruh pegawai**, bukan hanya miliknya sendiri.

## Ringkasan API

Semua endpoint berada di bawah prefix `/api` dan (kecuali login) memerlukan header `Authorization: Bearer <token>`.

| Endpoint | Keterangan |
|---|---|
| `POST /api/login` | Login dengan `nip` + `password`, mengembalikan token |
| `GET /api/me` · `POST /api/logout` | Profil & logout |
| `GET /api/stats/summary` | Statistik dashboard |
| `GET/POST/... /api/aktivitas` | CRUD aktivitas + unggah foto |
| `GET/POST/... /api/reports` | CRUD laporan + item + foto |
| `GET /api/reports/{id}/pdf` | Unduh PDF satu laporan |
| `GET /api/reports-rekap/pdf` | Rekap PDF gabungan (param `from`, `to`) |
| `GET /api/reports-rekap/bidang/{id}/pdf` | Rekap PDF per bidang |
| `categories`, `bidangs`, `jenis-layanans`, `lokasis`, `lokets`, `users` | CRUD master data (admin) |
| `POST /api/users/import` | Impor pegawai dari CSV |
| `GET /api/health` | Health check |

## Struktur Proyek (ringkas)

```
app/Http/Controllers/   # Controller API (Auth, Aktivitas, Report, master data, PDF)
app/Models/             # Eloquent models
database/migrations/    # Skema database
database/seeders/       # Data awal (akun default, bidang, lokasi, kategori)
resources/js/           # Frontend React (pages, components, api client)
resources/views/
  app.blade.php         # Entry SPA React
  pdf/                  # Template PDF (dompdf)
routes/api.php          # Route API
routes/web.php          # Catch-all SPA
```
