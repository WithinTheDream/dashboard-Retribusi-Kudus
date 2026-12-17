<?php

use App\Http\Controllers\Api\AppConfigController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BannerApiController;
use App\Http\Controllers\Api\FcmController;
use App\Http\Controllers\Api\MasterDataController;
use App\Http\Controllers\Api\PengajuanController;
use App\Http\Controllers\Api\Petugas\PembayaranController as PetugasPembayaranController;
use App\Http\Controllers\Api\Petugas\PengambilanController as PetugasPengambilanController;
use App\Http\Controllers\Api\Petugas\SetoranController as PetugasSetoranController;
use App\Http\Controllers\Api\Petugas\TagihanController as PetugasTagihanController;
use App\Http\Controllers\Api\Warga\MidtransPaymentController;
use App\Http\Controllers\Api\Warga\WargaDashboardController;
use Illuminate\Support\Facades\Route;

// Webhook resmi Midtrans (diverifikasi dengan SHA-512 signature key)
Route::post('/midtrans/webhook', [MidtransPaymentController::class, 'webhook'])
    ->name('api.midtrans.webhook');

Route::prefix('mobile')->group(function () {
    // Public Master Data routes
    Route::prefix('master')->group(function () {
        Route::get('/jenis-retribusi', [MasterDataController::class, 'jenisRetribusi']);
        Route::get('/kecamatan', [MasterDataController::class, 'kecamatan']);
        Route::get('/desa/{kecamatanId}', [MasterDataController::class, 'desa']);
    });

    // Public Auth, Banner & App Config routes (dengan rate limiting)
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:auth-register');
    Route::get('/banners', [BannerApiController::class, 'index']);
    Route::get('/app-config', [AppConfigController::class, 'index']);

    // Protected routes (Butuh Sanctum Bearer Token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::put('/profile', [AuthController::class, 'updateProfile'])
            ->middleware('throttle:sensitive-api');
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/change-password', [AuthController::class, 'changePassword'])
            ->middleware('throttle:password-change');

        // FCM Device Tokens & Preferensi Notifikasi
        Route::post('/fcm-token', [FcmController::class, 'registerToken']);
        Route::delete('/fcm-token', [FcmController::class, 'revokeToken']);
        Route::get('/notification-preferences', [FcmController::class, 'getPreferences']);
        Route::put('/notification-preferences', [FcmController::class, 'updatePreferences']);

        // Warga Endpoints (Hanya role 'user')
        Route::prefix('warga')->middleware('role:user')->group(function () {
            Route::get('/dashboard', [WargaDashboardController::class, 'index']);
            Route::post('/pengajuan', [PengajuanController::class, 'store'])
                ->middleware('throttle:sensitive-api');
            Route::post('/pengajuan/{pengajuan}/perbaiki', [PengajuanController::class, 'perbaiki'])
                ->middleware('throttle:sensitive-api');
            Route::get('/pengajuan/status', [PengajuanController::class, 'status']);
            Route::get('/pengajuan/dokumen/{dokumen}', [PengajuanController::class, 'previewDokumen']);

            // Pembayaran Online Midtrans
            Route::post('/pembayaran/midtrans/snap-token', [MidtransPaymentController::class, 'snapToken'])
                ->middleware('throttle:sensitive-api');
            Route::post('/pembayaran/midtrans/finish', [MidtransPaymentController::class, 'finish'])
                ->middleware('throttle:sensitive-api');
        });

        // Petugas Endpoints (Hanya role 'petugas')
        Route::prefix('petugas')->middleware('role:petugas')->group(function () {
            Route::get('/tagihan', [PetugasTagihanController::class, 'index']);
            Route::post('/pembayaran/tunai', [PetugasPembayaranController::class, 'tunai'])
                ->middleware('throttle:sensitive-api');
            Route::get('/setoran/rekap', [PetugasSetoranController::class, 'rekap']);
            Route::post('/setoran/submit', [PetugasSetoranController::class, 'submit'])
                ->middleware('throttle:sensitive-api');

            // TPS, Rute Warga, QR Code & Pengambilan Sampah
            Route::get('/tps', [PetugasPengambilanController::class, 'tps']);
            Route::get('/tps/{tps}', [PetugasPengambilanController::class, 'showTps']);
            Route::get('/rute-warga', [PetugasPengambilanController::class, 'ruteWarga']);
            Route::post('/scan-qr', [PetugasPengambilanController::class, 'scanQr'])
                ->middleware('throttle:sensitive-api');
            Route::get('/pengambilan-sampah', [PetugasPengambilanController::class, 'riwayat']);
            Route::post('/pengambilan-sampah', [PetugasPengambilanController::class, 'store'])
                ->middleware('throttle:sensitive-api');
        });
    });
});
