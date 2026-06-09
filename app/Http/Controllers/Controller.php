<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Hanya admin penuh.
     */
    protected function authorizeAdmin(Request $request, string $message = 'Hanya admin yang diizinkan.'): void
    {
        abort_unless($request->user()?->isAdmin(), 403, $message);
    }

    /**
     * Boleh mengelola master data (admin / koordinator bidang / koordinator sub-bidang).
     * Cek scope per-record dilakukan terpisah di tiap controller.
     */
    protected function authorizeManageMaster(Request $request, string $message = 'Anda tidak memiliki akses untuk mengubah master data.'): void
    {
        abort_unless($request->user()?->canManageMasterData(), 403, $message);
    }
}
