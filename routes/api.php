<?php

use App\Http\Controllers\AktivitasController;
use App\Http\Controllers\AktivitasImportExportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangSayaController;
use App\Http\Controllers\BidangController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\GratifikasiSurveyController;
use App\Http\Controllers\JenisLayananController;
use App\Http\Controllers\LoketController;
use App\Http\Controllers\SubBidangController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportPdfController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\TelegramController;
use App\Http\Controllers\WhatsappController;
use App\Http\Controllers\WhatsappMessageController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'app' => config('app.name')]));

Route::get('/config', [AuthController::class, 'config']);

// Rate limit: maksimal 10 percobaan login per menit per IP (mitigasi brute-force).
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Kabar dari Sipeba untuk pegawai (server-ke-server, token portal).
Route::post('/integrations/sipeba/notify', [\App\Http\Controllers\SipebaWebhookController::class, 'notify'])->middleware('throttle:300,1');

Route::get('/users/example-csv', [UserController::class, 'exampleCsv']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/stats/summary', [StatsController::class, 'summary']);

    Route::apiResource('categories', CategoryController::class);

    Route::get('bidangs', [BidangController::class, 'index']);
    Route::post('bidangs', [BidangController::class, 'store']);
    Route::patch('bidangs/{bidang}', [BidangController::class, 'update']);
    Route::patch('bidangs/{bidang}/order', [BidangController::class, 'order']);
    Route::delete('bidangs/{bidang}', [BidangController::class, 'destroy']);

    Route::get('jenis-layanans', [JenisLayananController::class, 'index']);
    Route::post('jenis-layanans', [JenisLayananController::class, 'store']);
    Route::patch('jenis-layanans/{jenis_layanan}', [JenisLayananController::class, 'update']);
    Route::delete('jenis-layanans/{jenis_layanan}', [JenisLayananController::class, 'destroy']);

    Route::get('reports-rekap/pdf', [ReportPdfController::class, 'rekapDownload']);
    Route::get('reports-rekap/preview', [ReportPdfController::class, 'rekapPreview']);
    Route::get('reports-rekap/semua/pdf', [ReportPdfController::class, 'rekapSemuaDownload']);
    Route::get('reports-rekap/semua/preview', [ReportPdfController::class, 'rekapSemuaPreview']);
    Route::post('reports-rekap/telegram', [ReportPdfController::class, 'sendTelegram']);

    // Laporan otomatis ke Telegram — admin only (guard di controller). Jadwalnya
    // terpisah dari WhatsApp, lihat TelegramService::REPORT_TIME_KEY.
    Route::prefix('telegram')->group(function () {
        Route::get('status', [TelegramController::class, 'status']);
        Route::post('report-schedule', [TelegramController::class, 'setReportSchedule']);
        Route::post('send-test', [TelegramController::class, 'sendTest']);
        Route::post('send-report', [TelegramController::class, 'sendReport']);
    });

    // Manajemen & pengiriman WhatsApp (WAHA) — admin only (guard di controller).
    Route::prefix('whatsapp')->group(function () {
        Route::get('status', [WhatsappController::class, 'status']);
        Route::get('qr', [WhatsappController::class, 'qr']);
        Route::get('groups', [WhatsappController::class, 'groups']);
        Route::get('contacts', [WhatsappController::class, 'contacts']);
        Route::post('group', [WhatsappController::class, 'setGroup']);
        Route::post('report-schedule', [WhatsappController::class, 'setReportSchedule']);
        Route::post('session/start', [WhatsappController::class, 'start']);
        Route::post('session/stop', [WhatsappController::class, 'stop']);
        Route::post('session/logout', [WhatsappController::class, 'logout']);
        Route::post('send-test', [WhatsappController::class, 'sendTest']);
        Route::post('send-report', [WhatsappController::class, 'sendReport']);

        // Pesan terjadwal (sekali/berulang, opsional gambar).
        Route::get('messages', [WhatsappMessageController::class, 'index']);
        Route::post('messages', [WhatsappMessageController::class, 'store']);
        Route::post('messages/{message}', [WhatsappMessageController::class, 'update']); // multipart update
        Route::delete('messages/{message}', [WhatsappMessageController::class, 'destroy']);
        Route::post('messages/{message}/toggle', [WhatsappMessageController::class, 'toggle']);
        Route::post('messages/{message}/send-now', [WhatsappMessageController::class, 'sendNow']);
        Route::get('messages/{message}/image', [WhatsappMessageController::class, 'image'])->name('whatsapp.message.image');
    });
    Route::get('reports-rekap/verifikasi-teknis/pdf', [ReportPdfController::class, 'rekapVerifikasiDownload']);
    Route::get('reports-rekap/verifikasi-teknis/preview', [ReportPdfController::class, 'rekapVerifikasiPreview']);
    Route::get('reports-rekap/verifikasi-teknis/data', [ReportPdfController::class, 'rekapVerifikasiData']);
    Route::get('reports-rekap/kehadiran/data', [ReportPdfController::class, 'rekapKehadiranData']);
    Route::get('reports-rekap/kehadiran/pdf', [ReportPdfController::class, 'rekapKehadiranDownload']);
    Route::get('reports-rekap/kehadiran/preview', [ReportPdfController::class, 'rekapKehadiranPreview']);
    Route::get('reports-rekap/pengunjung-spp/data', [ReportPdfController::class, 'rekapPengunjungSppData']);
    Route::get('reports-rekap/pengunjung-spp/pdf', [ReportPdfController::class, 'rekapPengunjungSppDownload']);
    Route::get('reports-rekap/pengunjung-spp/preview', [ReportPdfController::class, 'rekapPengunjungSppPreview']);
    Route::get('reports-rekap/pengunjung-online/data', [ReportPdfController::class, 'rekapPengunjungOnlineData']);
    Route::get('reports-rekap/pengunjung-online/pdf', [ReportPdfController::class, 'rekapPengunjungOnlineDownload']);
    Route::get('reports-rekap/pengunjung-online/preview', [ReportPdfController::class, 'rekapPengunjungOnlinePreview']);
    Route::get('reports-rekap/klinik-investasi/data', [ReportPdfController::class, 'rekapKlinikInvestasiData']);
    Route::get('reports-rekap/klinik-investasi/pdf', [ReportPdfController::class, 'rekapKlinikInvestasiDownload']);
    Route::get('reports-rekap/klinik-investasi/preview', [ReportPdfController::class, 'rekapKlinikInvestasiPreview']);
    Route::get('reports-rekap/penanaman-modal/data', [ReportPdfController::class, 'rekapPenanamanModalData']);
    Route::get('reports-rekap/penanaman-modal/export', [AktivitasImportExportController::class, 'penanamanModalExport']);
    Route::get('reports-rekap/penanaman-modal/pdf', [ReportPdfController::class, 'rekapPenanamanModalDownload']);
    Route::get('reports-rekap/penanaman-modal/preview', [ReportPdfController::class, 'rekapPenanamanModalPreview']);
    Route::get('reports-rekap/bidang/{bidang}/pdf', [ReportPdfController::class, 'rekapBidangDownload']);
    Route::get('reports-rekap/bidang/{bidang}/preview', [ReportPdfController::class, 'rekapBidangPreview']);
    Route::get('reports-rekap/sub-bidang/{sub_bidang}/pdf', [ReportPdfController::class, 'rekapSubBidangDownload']);
    Route::get('reports-rekap/sub-bidang/{sub_bidang}/preview', [ReportPdfController::class, 'rekapSubBidangPreview']);

    Route::get('aktivitas', [AktivitasController::class, 'index']);
    // Impor/ekspor Excel — harus didaftarkan sebelum route wildcard {aktivita}.
    Route::get('aktivitas/export', [AktivitasImportExportController::class, 'export']);
    Route::get('aktivitas/import/template', [AktivitasImportExportController::class, 'template']);
    Route::post('aktivitas/import', [AktivitasImportExportController::class, 'import']);
    // Unduhan untuk staf (non-admin): kolase foto PNG & rekap PDF (lingkup unit user).
    Route::get('aktivitas/dokumentasi', [ReportPdfController::class, 'staffDokumentasi']);
    Route::get('aktivitas/rekap', [ReportPdfController::class, 'staffRekap']);
    Route::get('aktivitas/{aktivita}', [AktivitasController::class, 'show']);
    Route::post('aktivitas', [AktivitasController::class, 'store']);
    Route::patch('aktivitas/{aktivita}', [AktivitasController::class, 'update']);
    Route::delete('aktivitas/{aktivita}', [AktivitasController::class, 'destroy']);
    Route::post('aktivitas/{aktivita}/photos', [AktivitasController::class, 'uploadPhoto']);
    Route::delete('aktivitas/{aktivita}/photos/{photo}', [AktivitasController::class, 'deletePhoto']);

    Route::get('sub-bidangs', [SubBidangController::class, 'index']);
    Route::post('sub-bidangs', [SubBidangController::class, 'store']);
    Route::patch('sub-bidangs/{sub_bidang}', [SubBidangController::class, 'update']);
    Route::patch('sub-bidangs/{sub_bidang}/order', [SubBidangController::class, 'order']);
    Route::delete('sub-bidangs/{sub_bidang}', [SubBidangController::class, 'destroy']);

    Route::get('lokets', [LoketController::class, 'index']);
    Route::post('lokets', [LoketController::class, 'store']);
    Route::patch('lokets/{loket}', [LoketController::class, 'update']);
    Route::delete('lokets/{loket}', [LoketController::class, 'destroy']);

    // Daftar petugas untuk dropdown input aktivitas (ter-scope ke unit user; semua role boleh).
    Route::get('petugas', [UserController::class, 'petugas']);
    Route::get('users', [UserController::class, 'index']);
    Route::post('users', [UserController::class, 'store']);
    Route::patch('users/{user}', [UserController::class, 'update']);
    Route::delete('users/{user}', [UserController::class, 'destroy']);
    Route::get('users/import/template', [UserController::class, 'template']);
    Route::post('users/import', [UserController::class, 'import']);

    Route::apiResource('reports', ReportController::class);
    Route::post('reports/{report}/items', [ReportController::class, 'storeItem']);
    Route::patch('reports/{report}/items/{item}', [ReportController::class, 'updateItem']);
    Route::delete('reports/{report}/items/{item}', [ReportController::class, 'destroyItem']);
    Route::post('reports/{report}/items/{item}/photos', [ReportController::class, 'uploadPhoto']);
    Route::delete('reports/{report}/items/{item}/photos/{photo}', [ReportController::class, 'deletePhoto']);

    Route::get('reports/{report}/pdf', [ReportPdfController::class, 'download']);
    Route::get('reports/{report}/preview', [ReportPdfController::class, 'preview']);

    // Survey Pengendalian Gratifikasi. Route literal didaftarkan sebelum wildcard {gratifikasi_survey}.
    Route::get('gratifikasi-surveys/status', [GratifikasiSurveyController::class, 'status']);
    Route::get('gratifikasi-surveys/rekap', [GratifikasiSurveyController::class, 'rekap']);
    Route::get('gratifikasi-surveys/rekap/pdf', [GratifikasiSurveyController::class, 'rekapPdf']);
    Route::apiResource('gratifikasi-surveys', GratifikasiSurveyController::class)
        ->parameters(['gratifikasi-surveys' => 'gratifikasi_survey'])
        ->except(['show']);
    Route::get('gratifikasi-surveys/{gratifikasi_survey}', [GratifikasiSurveyController::class, 'show']);

    // Barang Saya — proksi ke API Portal Pegawai Sipeba (lihat BarangSayaController).
    Route::prefix('barang')->controller(BarangSayaController::class)->group(function () {
        Route::get('summary', 'summary');
        Route::get('locations', 'locations');
        Route::get('my-items', 'myItems');
        Route::get('items', 'items');
        Route::get('items/{id}', 'show')->whereNumber('id');
        Route::post('items/{id}/claim', 'claim')->whereNumber('id')->middleware('throttle:30,1');
        Route::post('items/{id}/release', 'release')->whereNumber('id')->middleware('throttle:30,1');
        Route::get('maintenance-requests', 'requests');
        Route::post('maintenance-requests', 'storeRequest')->middleware('throttle:20,1');
    });

    // Minta Barang — permintaan barang persediaan ke gudang Sipeba (lihat MintaBarangController).
    Route::prefix('notifikasi')->controller(\App\Http\Controllers\NotifikasiController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('summary', 'summary');
        Route::post('read-all', 'readAll');
        Route::post('push', 'subscribe')->middleware('throttle:20,1');
        Route::delete('push', 'unsubscribe');
        Route::post('test', 'test')->middleware('throttle:6,1');
        Route::post('{id}/read', 'read')->whereUuid('id');
    });

    Route::prefix('minta-barang')->controller(\App\Http\Controllers\MintaBarangController::class)->group(function () {
        Route::get('categories', 'categories');
        Route::get('items', 'items');
        Route::get('requests', 'requests');
        Route::get('requests/{id}', 'show')->whereNumber('id');
        Route::post('requests', 'store')->middleware('throttle:20,1');
        Route::post('requests/{id}/cancel', 'cancel')->whereNumber('id')->middleware('throttle:30,1');
    });
});


Route::get('/refresh-pengunjung-online', [AktivitasController::class, 'refreshPengunjungOnlineWebsite']);
