<?php

use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FamilyMemberController;
use App\Http\Controllers\FamilyQrController;
use App\Http\Controllers\TabitaDocumentController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::view('profile', 'profile')->name('profile');

    // Master data
    Route::view('gereja', 'gereja')
        ->middleware('role:gereja')
        ->name('gereja');

    Route::view('nominal-presets', 'nominal-presets')
        ->middleware('role:nominal-presets')
        ->name('nominal-presets');

    Route::view('pengaturan-cetak', 'pengaturan-cetak')
        ->middleware('role:pengaturan-cetak')
        ->name('pengaturan-cetak');

    Route::view('pengguna', 'pengguna')
        ->middleware('role:pengguna')
        ->name('pengguna');

    Route::view('wilayah-lingkungan', 'wilayah-lingkungan')
        ->middleware('role:wilayah-lingkungan')
        ->name('wilayah-lingkungan');

    Route::view('role-permission', 'role-permission')
        ->middleware('role:role-permission')
        ->name('role-permission');

    Route::middleware('role:backup')->group(function () {
        Route::get('backup', [BackupController::class, 'index'])->name('backup');
        Route::get('backup/download', [BackupController::class, 'download'])->name('backup.download');
        Route::get('backup/download/gz', [BackupController::class, 'downloadGz'])->name('backup.download.gz');
        Route::get('backup/download/excel', [BackupController::class, 'downloadExcel'])->name('backup.download.excel');
    });

    // Manajemen
    Route::view('keluarga', 'keluarga')
        ->middleware('role:keluarga')
        ->name('keluarga');

    Route::middleware('role:keluarga')->group(function () {
        Route::get('keluarga/cetak', [FamilyQrController::class, 'cetak'])
            ->name('keluarga.cetak');

        Route::get('keluarga/{family}/qr', [FamilyQrController::class, 'show'])
            ->name('keluarga.qr');

        Route::get('keluarga/{family}/riwayat', [FamilyQrController::class, 'history'])
            ->name('keluarga.riwayat');

        Route::get('keluarga/{family}/riwayat/excel', [FamilyQrController::class, 'historyExcel'])
            ->name('keluarga.riwayat.excel');

        Route::get('keluarga/{family}/riwayat/pdf', [FamilyQrController::class, 'historyPdf'])
            ->name('keluarga.riwayat.pdf');
    });

    Route::view('persembahan', 'persembahan')
        ->middleware('role:persembahan')
        ->name('persembahan');

    Route::view('void-requests', 'void-requests')
        ->middleware('role:persetujuan-void')
        ->name('void-requests');

    Route::middleware('role:laporan')->group(function () {
        Route::view('laporan/bulanan', 'laporan-bulanan')->name('laporan.bulanan');
        Route::view('laporan/tahunan', 'laporan-tahunan')->name('laporan.tahunan');

        Route::get('laporan/bulanan/excel', [ReportController::class, 'monthlyExcel'])->name('laporan.bulanan.excel');
        Route::get('laporan/bulanan/pdf', [ReportController::class, 'monthlyPdf'])->name('laporan.bulanan.pdf');
        Route::get('laporan/tahunan/excel', [ReportController::class, 'yearlyExcel'])->name('laporan.tahunan.excel');
        Route::get('laporan/tahunan/pdf', [ReportController::class, 'yearlyPdf'])->name('laporan.tahunan.pdf');

        Route::get('laporan/keluarga', [ReportController::class, 'keluargaList'])->name('laporan.keluarga');
        Route::get('laporan/keluarga/{family}', [ReportController::class, 'keluargaRiwayat'])->name('laporan.keluarga.riwayat');
        Route::get('laporan/keluarga/{family}/excel', [ReportController::class, 'keluargaExcel'])->name('laporan.keluarga.excel');
        Route::get('laporan/keluarga/{family}/pdf', [ReportController::class, 'keluargaPdf'])->name('laporan.keluarga.pdf');
    });

    Route::view('audit', 'audit-log')
        ->middleware('role:audit')
        ->name('audit.log');

    Route::get('keluarga/{family}/anggota', [FamilyMemberController::class, 'index'])
        ->middleware('role:keluarga')
        ->name('keluarga.anggota');

    // ===== Tabita (Rukun Kematian) =====
    Route::prefix('tabita')->name('tabita.')->group(function () {
        Route::view('peserta', 'tabita.page', ['livewireComponent' => 'tabita.membership-manager', 'title' => 'Peserta Tabita'])
            ->middleware('role:tabita-peserta')->name('peserta');

        Route::middleware('role:tabita-iuran')->group(function () {
            Route::view('pembayaran', 'tabita.page', ['livewireComponent' => 'tabita.record-payment', 'title' => 'Penerimaan Iuran Tabita', 'qrScanner' => true])
                ->name('pembayaran');
            Route::view('kolektif', 'tabita.page', ['livewireComponent' => 'tabita.collective-payment', 'title' => 'Setoran Kolektif Tabita'])
                ->name('kolektif');
            Route::view('riwayat', 'tabita.page', ['livewireComponent' => 'tabita.payment-history', 'title' => 'Riwayat Penerimaan Tabita'])
                ->name('riwayat');
            Route::get('kwitansi/{payment}', [TabitaDocumentController::class, 'kwitansi'])->name('kwitansi');
            Route::get('setoran/{collection}', [TabitaDocumentController::class, 'setoran'])->name('setoran');
        });

        Route::view('monitoring', 'tabita.page', ['livewireComponent' => 'tabita.payment-monitor', 'title' => 'Monitoring Iuran Tabita'])
            ->middleware('role:tabita-monitoring')->name('monitoring');

        Route::view('klaim', 'tabita.page', ['livewireComponent' => 'tabita.claim-manager', 'title' => 'Klaim Santunan Tabita'])
            ->middleware('role:tabita-klaim')->name('klaim');

        Route::view('persetujuan', 'tabita.page', ['livewireComponent' => 'tabita.approvals', 'title' => 'Persetujuan Tabita'])
            ->middleware('role:tabita-persetujuan')->name('persetujuan');

        Route::view('kas', 'tabita.page', ['livewireComponent' => 'tabita.cash-book', 'title' => 'Kas Tabita'])
            ->middleware('role:tabita-kas')->name('kas');

        Route::middleware('role:tabita-laporan')->group(function () {
            Route::view('laporan', 'tabita.page', ['livewireComponent' => 'tabita.tabita-report', 'title' => 'Laporan Tabita'])
                ->name('laporan');
            Route::get('laporan/excel', [TabitaDocumentController::class, 'rekapExcel'])->name('laporan.excel');
        });

        Route::view('kebijakan', 'tabita.page', ['livewireComponent' => 'tabita.policy-manager', 'title' => 'Kebijakan Tabita'])
            ->middleware('role:tabita-kebijakan')->name('kebijakan');
    });
});

require __DIR__.'/auth.php';
