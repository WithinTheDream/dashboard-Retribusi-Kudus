<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AppConfigController;
use App\Http\Controllers\Api\BannerApiController;
use App\Http\Controllers\Api\PengajuanController;
use App\Http\Controllers\Api\MasterDataController;

Route::prefix('mobile')->group(function () {
    // Public Master Data & App Config routes
    Route::get('/banners', [BannerApiController::class, 'index']);
    Route::get('/app-config', [AppConfigController::class, 'index']);

    Route::prefix('master')->group(function () {
        Route::get('/jenis-retribusi', [MasterDataController::class, 'jenisRetribusi']);
        Route::get('/kecamatan', [MasterDataController::class, 'kecamatan']);
        Route::get('/desa/{kecamatanId}', [MasterDataController::class, 'desa']);
        Route::get('/tps', [MasterDataController::class, 'tps']);
    });

    // Public Auth routes
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [\App\Http\Controllers\Api\Auth\RegisterController::class, 'register']);
    // Public Midtrans Webhook Callback
    Route::post('/midtrans/notification', [\App\Http\Controllers\Api\Warga\MidtransPaymentController::class, 'notificationCallback']);

    // Protected routes (Butuh Token)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/password', [AuthController::class, 'changePassword']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/fcm-token', [AuthController::class, 'updateFcmToken']);
        
        // Warga Endpoints
        Route::prefix('warga')->group(function () {
            Route::get('/dashboard', [\App\Http\Controllers\Api\Warga\WargaDashboardController::class, 'index']);
            Route::post('/pengajuan', [PengajuanController::class, 'store']);
            Route::post('/pengajuan/{id}/perbaiki', [PengajuanController::class, 'update']);
            Route::get('/pengajuan/status', [PengajuanController::class, 'status']);
            // Midtrans Online Payment
            Route::post('/pembayaran/midtrans/snap-token', [\App\Http\Controllers\Api\Warga\MidtransPaymentController::class, 'createSnapToken']);
            Route::post('/pembayaran/midtrans/finish', [\App\Http\Controllers\Api\Warga\MidtransPaymentController::class, 'finishPayment']);
        });
        
        // Petugas Endpoints
        Route::prefix('petugas')->group(function () {
            Route::get('/tagihan', [\App\Http\Controllers\Api\Petugas\TagihanController::class, 'index']);
            Route::post('/pembayaran/tunai', [\App\Http\Controllers\Api\Petugas\PembayaranController::class, 'tunai']);
            Route::get('/setoran/rekap', [\App\Http\Controllers\Api\Petugas\SetoranController::class, 'rekap']);
            Route::get('/setoran/riwayat', [\App\Http\Controllers\Api\Petugas\SetoranController::class, 'riwayat']);
            Route::post('/setoran/submit', [\App\Http\Controllers\Api\Petugas\SetoranController::class, 'submit']);

            // Pengambilan Sampah & Rute TPS / Warga
            Route::get('/tps', [\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class, 'index']);
            Route::get('/tps/{id}', [\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class, 'show']);
            Route::get('/rute-warga', [\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class, 'daftarWargaRute']);
            Route::get('/daftar-warga-rute', [\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class, 'daftarWargaRute']);
            Route::post('/tps/scan-qr', [\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class, 'scanQr']);
            Route::post('/scan-qr', [\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class, 'scanQr']);
            Route::get('/pengambilan-sampah', [\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class, 'riwayat']);
            Route::post('/pengambilan-sampah', [\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class, 'store']);
        });
    });
});
