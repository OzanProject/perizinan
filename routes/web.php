<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Http\Controllers\Public\LandingPageController::class, 'index'])->name('landing');
Route::get('/jenis-perizinan', [\App\Http\Controllers\Public\LandingPageController::class, 'jenisPerizinan'])->name('perizinan.jenis');
Route::get('/faq', [\App\Http\Controllers\Public\LandingPageController::class, 'faq'])->name('landing.faq');
Route::get('/lacak-status', [\App\Http\Controllers\Public\LandingPageController::class, 'lacakStatus'])->name('landing.track');
Route::get('/unduhan', [\App\Http\Controllers\Public\LandingPageController::class, 'unduhan'])->name('landing.unduhan');
Route::get('/unduhan/file/{id}', [\App\Http\Controllers\Public\LandingPageController::class, 'downloadFile'])->name('landing.unduhan.file');
Route::get('/track', [\App\Http\Controllers\Public\TrackingController::class, 'track'])
    ->middleware('throttle:30,1')
    ->name('track.check');

// Public Verification Route (Anti-Tamper & Immutable)
Route::get('/verify/{hash}', [\App\Http\Controllers\Public\VerificationController::class, 'verify'])->name('perizinan.verify');
Route::get('/verify/{hash}/download', [\App\Http\Controllers\Public\VerificationController::class, 'download'])->name('perizinan.verify.download');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        if (auth()->user()->hasAnyRole(['super_admin', 'bidang_dikmas', 'bidang_paud'])) {
            return redirect()->route('super_admin.dashboard');
        }
        return redirect()->route('admin_lembaga.dashboard');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin Lembaga Routes
    Route::group(['prefix' => 'admin-lembaga', 'as' => 'admin_lembaga.', 'middleware' => ['role:admin_lembaga']], function () {
        Route::get('/dashboard', [\App\Http\Controllers\Backend\DashboardController::class, 'index'])->name('dashboard');

        // Profil Lembaga
        Route::get('/profil', [\App\Http\Controllers\Backend\AdminLembaga\ProfileController::class, 'index'])->name('profile.index');
        Route::post('/profil', [\App\Http\Controllers\Backend\AdminLembaga\ProfileController::class, 'update'])->name('profile.update');

        Route::get('/perizinan', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'index'])->name('perizinan.index');
        Route::get('/perizinan/create', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'create'])->name('perizinan.create');
        Route::get('/perizinan/{perizinan}', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'show'])->name('perizinan.show');
        Route::get('/perizinan/{perizinan}/edit', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'edit'])->name('perizinan.edit');
        Route::put('/perizinan/{perizinan}', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'update'])->name('perizinan.update');
        Route::post('/perizinan/{perizinan}/upload-dokumen', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'uploadDokumen'])->name('perizinan.upload_dokumen');
        Route::delete('/perizinan/{perizinan}/dokumen/{dokumen}', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'deleteDokumen'])->name('perizinan.delete_dokumen');
        Route::post('/perizinan/{perizinan}/update-data', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'updateData'])->name('perizinan.update_data');
        Route::post('/perizinan/{perizinan}/confirm-taken', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'confirmTaken'])->name('perizinan.confirm_taken');
        Route::delete('/perizinan/{perizinan}', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'destroy'])->name('perizinan.destroy');
        Route::post('/perizinan', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'store'])->name('perizinan.store');
        Route::post('/perizinan/{perizinan}/submit', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'submit'])->name('perizinan.submit');
        Route::get('/perizinan/{perizinan}/receipt', [\App\Http\Controllers\Backend\AdminLembaga\PerizinanController::class, 'receipt'])->name('perizinan.receipt');
        Route::post('/perizinan/{perizinan}/discussion', [\App\Http\Controllers\Backend\PerizinanDiscussionController::class, 'store'])->name('perizinan.discussion.store');

        // Panduan Sistem
        Route::get('/panduan', [\App\Http\Controllers\Backend\AdminLembaga\GuideController::class, 'index'])->name('guide.index');
    });

    // Super Admin & Bidang Routes
    Route::group(['prefix' => 'super-admin', 'as' => 'super_admin.', 'middleware' => ['role:super_admin|bidang_dikmas|bidang_paud']], function () {
        Route::get('/dashboard', [\App\Http\Controllers\Backend\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/perizinan', [\App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'index'])->name('perizinan.index');
        Route::get('/perizinan/{perizinan}', [\App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'show'])->name('perizinan.show');
        Route::get('/perizinan/{perizinan}/finalisasi', [\App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'showFinalisasi'])->name('perizinan.finalisasi');
        Route::post('/perizinan/{perizinan}/release', [\App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'release'])->name('perizinan.release');
        Route::post('perizinan/{perizinan}/approve', [App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'approve'])->name('perizinan.approve');
        Route::post('perizinan/{perizinan}/cancel-approval', [App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'cancelApproval'])->name('perizinan.cancel_approval');
        Route::post('perizinan/{perizinan}/auto-release', [App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'autoRelease'])->name('perizinan.auto_release');
        Route::post('perizinan/{perizinan}/revision', [App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'needRevision'])->name('perizinan.revision');
        Route::post('perizinan/{perizinan}/reject', [App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'reject'])->name('perizinan.reject');
        Route::post('perizinan/{perizinan}/dokumen/{dokumen}/review', [App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'reviewDokumen'])->name('perizinan.dokumen.review');
        Route::post('perizinan/{perizinan}/dokumen/upload', [App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'uploadDokumen'])->name('perizinan.dokumen.upload');
        Route::post('/perizinan/{perizinan}/discussion', [\App\Http\Controllers\Backend\PerizinanDiscussionController::class, 'store'])->name('perizinan.discussion.store');

        // Pengguna
        Route::resource('users', \App\Http\Controllers\Backend\SuperAdmin\UserController::class);
        Route::post('users/{user}/reset-password', [\App\Http\Controllers\Backend\SuperAdmin\UserController::class, 'resetPassword'])->name('users.reset_password');

        // Laporan
        Route::get('/laporan', [\App\Http\Controllers\Backend\SuperAdmin\ReportController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/export-excel', [\App\Http\Controllers\Backend\SuperAdmin\ReportController::class, 'exportExcel'])->name('laporan.export_excel');
        Route::get('/laporan/export-pdf', [\App\Http\Controllers\Backend\SuperAdmin\ReportController::class, 'exportPdf'])->name('laporan.export_pdf');
        Route::get('/laporan/kecamatan', [\App\Http\Controllers\Backend\SuperAdmin\RekapKecamatanController::class, 'index'])->name('laporan.kecamatan');

        // Penerbitan Sertifikat
        Route::group(['prefix' => 'penerbitan', 'as' => 'penerbitan.'], function () {
            Route::get('/antrian', [\App\Http\Controllers\Backend\SuperAdmin\PenerbitanController::class, 'antrian'])->name('antrian');
            Route::get('/riwayat', [\App\Http\Controllers\Backend\SuperAdmin\PenerbitanController::class, 'riwayat'])->name('riwayat');
            Route::get('/pusat-cetak', [\App\Http\Controllers\Backend\SuperAdmin\PenerbitanController::class, 'pusatCetak'])->name('pusat_cetak');
            Route::get('/{perizinan}/preview', [\App\Http\Controllers\Backend\SuperAdmin\PenerbitanController::class, 'preview'])->name('preview');
            Route::get('/{perizinan}/print-html', [\App\Http\Controllers\Backend\SuperAdmin\PenerbitanController::class, 'printHtml'])->name('print_html');
            Route::get('/{perizinan}/export-pdf', [\App\Http\Controllers\Backend\SuperAdmin\PenerbitanController::class, 'exportPdf'])->name('export_pdf');
            Route::get('/{perizinan}/export-word', [\App\Http\Controllers\Backend\SuperAdmin\PenerbitanController::class, 'exportWord'])->name('export_word');
            Route::get('/{perizinan}/export-excel', [\App\Http\Controllers\Backend\SuperAdmin\PenerbitanController::class, 'exportExcel'])->name('export_excel');
            Route::post('/{perizinan}/finalisasi', [\App\Http\Controllers\Backend\SuperAdmin\PenerbitanController::class, 'finalisasi'])->name('finalisasi');
        });

        // Fitur khusus Super Admin Dinas
        Route::middleware('role:super_admin')->group(function () {
            // Hapus Aman (Soft Delete) & Sampah Pengajuan Perizinan (Non-Terbit)
            Route::delete('perizinan/bulk-destroy', [\App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'bulkDestroy'])->name('perizinan.bulk_destroy');
            Route::delete('perizinan/{perizinan}', [\App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'destroy'])->name('perizinan.destroy');
            Route::post('perizinan/{id}/restore', [\App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'restore'])->name('perizinan.restore');
            Route::delete('perizinan/{id}/force-delete', [\App\Http\Controllers\Backend\SuperAdmin\PerizinanController::class, 'forceDelete'])->name('perizinan.force_delete');

            // Manajemen Lembaga
            Route::delete('lembaga/bulk-destroy', [\App\Http\Controllers\Backend\SuperAdmin\LembagaController::class, 'bulkDestroy'])->name('lembaga.bulk_destroy');
            Route::resource('lembaga', \App\Http\Controllers\Backend\SuperAdmin\LembagaController::class);

            // Master Data: Jenis Perizinan
            Route::delete('jenis-perizinan/bulk-destroy', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanController::class, 'bulkDestroy'])->name('jenis_perizinan.bulk_destroy');
            Route::resource('jenis-perizinan', \App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanController::class)->names('jenis_perizinan');
            Route::get('jenis-perizinan/{jenisPerizinan}/template', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanTemplateController::class, 'edit'])->name('jenis_perizinan.template');
            Route::post('jenis-perizinan/{jenisPerizinan}/template', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanTemplateController::class, 'update'])->name('jenis_perizinan.template.update');
            Route::post('jenis-perizinan/{jenisPerizinan}/template/preview', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanTemplateController::class, 'preview'])->name('jenis_perizinan.template.preview');
            Route::post('jenis-perizinan/{jenisPerizinan}/presets', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanTemplateController::class, 'storePreset'])->name('jenis_perizinan.presets.store');
            Route::delete('jenis-perizinan/{jenisPerizinan}/presets/{templatePreset}', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanTemplateController::class, 'destroyPreset'])->name('jenis_perizinan.presets.destroy');
            Route::get('jenis-perizinan/{jenisPerizinan}/syarat', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanSyaratController::class, 'index'])->name('jenis_perizinan.syarat.index');
            Route::post('jenis-perizinan/{jenisPerizinan}/syarat', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanSyaratController::class, 'store'])->name('jenis_perizinan.syarat.store');
            Route::put('jenis-perizinan/{jenisPerizinan}/syarat/{syarat}', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanSyaratController::class, 'update'])->name('jenis_perizinan.syarat.update');
            Route::delete('jenis-perizinan/{jenisPerizinan}/syarat/{syarat}', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanSyaratController::class, 'destroy'])->name('jenis_perizinan.syarat.destroy');

            // Form Builder
            Route::get('jenis-perizinan/{jenisPerizinan}/form', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanFormController::class, 'edit'])->name('jenis_perizinan.form');
            Route::post('jenis-perizinan/{jenisPerizinan}/form', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanFormController::class, 'update'])->name('jenis_perizinan.form.update');
            Route::get('jenis-perizinan/{jenisPerizinan}/form/template-excel', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanFormController::class, 'downloadTemplateExcel'])->name('jenis_perizinan.form.template_excel');
            Route::get('jenis-perizinan/{jenisPerizinan}/form/export-excel', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanFormController::class, 'exportExcel'])->name('jenis_perizinan.form.export_excel');
            Route::post('jenis-perizinan/{jenisPerizinan}/form/import-excel', [\App\Http\Controllers\Backend\SuperAdmin\JenisPerizinanFormController::class, 'importExcel'])->name('jenis_perizinan.form.import_excel');

            // Master Data: Jenjang Pendidikan
            Route::resource('jenjang', \App\Http\Controllers\Backend\SuperAdmin\JenjangController::class)->except('show', 'create', 'edit');

            // Settings
            Route::get('/settings', [\App\Http\Controllers\Backend\SuperAdmin\SettingController::class, 'index'])->name('settings.index');
            Route::post('/settings/profile', [\App\Http\Controllers\Backend\SuperAdmin\SettingController::class, 'updateProfile'])->name('settings.profile.update');
            Route::post('/settings/app', [\App\Http\Controllers\Backend\SuperAdmin\SettingController::class, 'updateApp'])->name('settings.app.update');
            Route::post('/settings/security', [\App\Http\Controllers\Backend\SuperAdmin\SettingController::class, 'updateSecurity'])->name('settings.security.update');
            Route::post('/settings/cache-clear', [\App\Http\Controllers\Backend\SuperAdmin\SettingController::class, 'clearCache'])->name('settings.cache.clear');
            Route::post('/settings/backup', [\App\Http\Controllers\Backend\SuperAdmin\SettingController::class, 'backupDb'])->name('settings.backup');
            Route::post('/settings/restore', [\App\Http\Controllers\Backend\SuperAdmin\SettingController::class, 'restoreDb'])->name('settings.restore');
            Route::post('/settings/delete-image', [\App\Http\Controllers\Backend\SuperAdmin\SettingController::class, 'deleteImage'])->name('settings.delete_image');
            Route::post('/settings/smtp', [\App\Http\Controllers\Backend\SuperAdmin\SettingController::class, 'updateSmtp'])->name('settings.smtp.update');
            Route::post('/settings/smtp-test', [\App\Http\Controllers\Backend\SuperAdmin\SettingController::class, 'testEmail'])->name('settings.smtp.test');

            // Landing Page settings
            Route::get('/landing-page', [\App\Http\Controllers\Backend\SuperAdmin\LandingPageController::class, 'index'])->name('landing_page.index');
            Route::post('/landing-page', [\App\Http\Controllers\Backend\SuperAdmin\LandingPageController::class, 'update'])->name('landing_page.update');

            Route::get('downloads/{download}/download', [\App\Http\Controllers\Backend\SuperAdmin\DownloadController::class, 'download'])->name('downloads.download');
            Route::resource('downloads', \App\Http\Controllers\Backend\SuperAdmin\DownloadController::class)->except('show');
        });
    });
});

require __DIR__ . '/auth.php';
