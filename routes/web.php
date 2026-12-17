<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BroadcastNotificationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\JenisRetribusiController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\PengajuanController;
use App\Http\Controllers\Admin\PengambilanController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\PetugasController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SetoranController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TagihanController;
use App\Http\Controllers\Admin\TarifController;
use App\Http\Controllers\Admin\TpsController;
use App\Http\Controllers\Admin\WajibRetribusiController;
use App\Http\Controllers\Admin\WilayahController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Root redirect aman
Route::get('/', function () {
    if (auth()->check() && auth()->user()->canAccessAdminPanel()) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/captcha-image', [AuthController::class, 'generateCaptcha'])->name('captcha.image');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:auth-login')
        ->name('login.process');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // 1. Utama: Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        // 2. Data Master: Wilayah (Kecamatan & Desa), Jenis Retribusi, Tarif, TPS
        Route::resource('wilayah', WilayahController::class)->except(['show']);
        Route::post('wilayah/{kecamatan}/desa', [WilayahController::class, 'storeDesa'])
            ->middleware('permission:wilayah.create')
            ->name('wilayah.desa.store');
        Route::put('desa/{desa}', [WilayahController::class, 'updateDesa'])
            ->middleware('permission:wilayah.update')
            ->name('wilayah.desa.update');
        Route::delete('desa/{desa}', [WilayahController::class, 'destroyDesa'])
            ->middleware('permission:wilayah.delete')
            ->name('wilayah.desa.destroy');
        Route::resource('jenis-retribusi', JenisRetribusiController::class)->except(['show']);
        Route::resource('tarif', TarifController::class)->except(['show']);
        Route::resource('tps', TpsController::class)->except(['show']);

        // 3. Data Operasional: Wajib Retribusi & AJAX Desa
        Route::resource('wajib-retribusi', WajibRetribusiController::class);
        Route::get('api/desa-by-kecamatan/{kecamatan}', [WajibRetribusiController::class, 'getDesaByKecamatan'])
            ->name('api.desa-by-kecamatan');

        // 4. Data Operasional: Pengajuan & Private Dokumen Preview
        Route::get('pengajuan/dokumen/{dokumen}', [PengajuanController::class, 'previewDokumen'])
            ->middleware('permission:pengajuan.view')
            ->name('pengajuan.dokumen');
        Route::resource('pengajuan', PengajuanController::class)->except(['show']);

        // 5. Data Operasional: Tagihan
        Route::post('tagihan/generate', [TagihanController::class, 'generate'])
            ->middleware('permission:tagihan.create')
            ->name('tagihan.generate');
        Route::resource('tagihan', TagihanController::class)->except(['show']);

        // 6. Data Operasional: Pembayaran & Setoran
        Route::resource('pembayaran', PembayaranController::class)->except(['show']);

        Route::post('setoran/{setoran}/verify', [SetoranController::class, 'verify'])
            ->middleware('permission:setoran.update')
            ->name('setoran.verify');
        Route::resource('setoran', SetoranController::class)->only(['index', 'show']);

        // 7. Operasional Lapangan: Petugas & Monitoring Pengambilan Sampah
        Route::resource('petugas', PetugasController::class)->except(['show']);
        Route::get('pengambilan', [PengambilanController::class, 'index'])
            ->middleware('permission:pengambilan.view')
            ->name('pengambilan.index');

        // 8. Laporan & Audit Log
        Route::get('laporan', [LaporanController::class, 'index'])
            ->middleware('permission:laporan.view')
            ->name('laporan.index');
        Route::get('laporan/pdf', [LaporanController::class, 'exportPdf'])
            ->middleware('permission:laporan.export')
            ->name('laporan.pdf');
        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit.view')
            ->name('audit-logs.index');

        // 9. Sistem: Pengguna, Role, Banner, Broadcast FCM & Pengaturan
        Route::resource('pengguna', PenggunaController::class)->except(['show']);
        Route::resource('roles', RoleController::class)->except(['show']);
        Route::resource('banners', BannerController::class)->except(['show']);
        Route::get('broadcast', [BroadcastNotificationController::class, 'index'])
            ->middleware('permission:broadcast.view')
            ->name('broadcast.index');
        Route::get('broadcast/create', [BroadcastNotificationController::class, 'create'])
            ->middleware('permission:broadcast.create')
            ->name('broadcast.create');
        Route::get('broadcast/preview', [BroadcastNotificationController::class, 'preview'])
            ->middleware('permission:broadcast.create')
            ->name('broadcast.preview');
        Route::post('broadcast', [BroadcastNotificationController::class, 'store'])
            ->middleware('permission:broadcast.create')
            ->name('broadcast.store');
        Route::get('pengaturan', [SettingController::class, 'index'])
            ->middleware('permission:pengaturan.view')
            ->name('pengaturan.index');
        Route::post('pengaturan', [SettingController::class, 'update'])
            ->middleware('permission:pengaturan.update')
            ->name('pengaturan.update');
    });
