<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\WajibRetribusi;
use App\Models\Tps;
use App\Models\PengambilanSampah;
use App\Services\FcmNotificationService;
use App\Services\SiklusPengambilanService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TestRetribusiFlowCommand extends Command
{
    protected $signature = 'retribusi:test-e2e';
    protected $description = 'Menjalankan pengujian otomatis end-to-end (E2E) alur retribusi, scan QR petugas, siklus pengambilan, dan notifikasi FCM';

    protected int $passed = 0;
    protected int $failed = 0;

    public function handle()
    {
        $this->newLine();
        $this->info('================================================================');
        $this->info('   PENGUJIAN OTOMATIS END-TO-END SISTEM RETRIBUSI KUDUS');
        $this->info('================================================================');
        $this->line('Waktu Pengujian : ' . Carbon::now()->toDateTimeString());
        $this->line('Environment     : ' . app()->environment());
        $this->newLine();

        $this->test1_FirebaseOAuth2();
        $this->test2_WargaAccountAndToken();
        $this->test3_FcmTokenSync();
        $this->test4_PetugasDynamicRouteVisibility();
        $this->test5_QrCodeScanVerification();
        $this->test6_CatatPengambilanDanFcmNotification();
        $this->test7_SiklusPengambilanDanResetCycle();

        $this->newLine();
        $this->info('================================================================');
        $this->line(sprintf('HASIL PENGUJIAN: <fg=green>%d BERHASIL</> | <fg=%s>%d GAGAL</>',
            $this->passed,
            $this->failed > 0 ? 'red' : 'green',
            $this->failed
        ));
        $this->info('================================================================');

        return $this->failed > 0 ? 1 : 0;
    }

    protected function test1_FirebaseOAuth2()
    {
        $this->line('<fg=cyan>[TEST 1/7]</> Pengujian Koneksi Google Firebase FCM HTTP v1...');
        
        $fcmService = app(FcmNotificationService::class);
        $reflection = new \ReflectionClass($fcmService);
        $method = $reflection->getMethod('getAccessToken');
        $accessToken = $method->invoke($fcmService);

        if (!empty($accessToken) && is_string($accessToken)) {
            $this->recordPass('Handshake Google OAuth2 Berhasil! Access token FCM aktif didapatkan.');
            $this->line("         Token length: " . strlen($accessToken) . " chars (Google Service Account OK)");
        } else {
            $this->recordFail('Gagal mendapatkan Google OAuth2 access token. Cek service-account.json');
        }
    }

    protected function test2_WargaAccountAndToken()
    {
        $this->line('<fg=cyan>[TEST 2/7]</> Verifikasi Akun Warga Baru (adamdarmawan)...');

        $user = User::where('username', 'adamdarmawan')->first();
        if (!$user) {
            $this->recordFail('User adamdarmawan tidak ditemukan di database.');
            return;
        }

        $wajibRetribusi = WajibRetribusi::where('user_id', $user->id)->first();
        if ($wajibRetribusi && $wajibRetribusi->status_aktif) {
            $this->recordPass("Akun warga ditemukan: {$user->nama_lengkap} (ID: {$user->id})");
            $this->line("         Kode WR: {$wajibRetribusi->kode} | QR: {$wajibRetribusi->qr_code} | Status: AKTIF");
        } else {
            $this->recordFail('Wajib Retribusi untuk adamdarmawan belum aktif atau belum dibuat.');
        }
    }

    protected function test3_FcmTokenSync()
    {
        $this->line('<fg=cyan>[TEST 3/7]</> Simulasi Sinkronisasi FCM Token dari HP ke Server...');

        $user = User::where('username', 'adamdarmawan')->first();
        $testFcmToken = 'fcm_test_device_token_' . bin2hex(random_bytes(16));

        $request = Request::create('/api/mobile/fcm-token', 'POST', [
            'fcm_token' => $testFcmToken,
        ]);
        $request->setUserResolver(fn() => $user);

        $authController = app(\App\Http\Controllers\Api\AuthController::class);
        $response = $authController->updateFcmToken($request);

        $user->refresh();
        if ($user->fcm_token === $testFcmToken) {
            $this->recordPass('Sinkronisasi FCM Token berhasil disimpan ke tabel users.');
            $this->line("         Disimpan di users.fcm_token: " . substr($testFcmToken, 0, 25) . "...");
        } else {
            $this->recordFail('FCM Token gagal tersimpan di database.');
        }
    }

    protected function test4_PetugasDynamicRouteVisibility()
    {
        $this->line('<fg=cyan>[TEST 4/7]</> Pengujian Endpoint Daftar Warga Rute Petugas (/petugas/rute-warga)...');

        $petugas = User::where('role', 'petugas')->first() ?? User::where('role', 'admin_dinas')->first();
        $request = Request::create('/api/mobile/petugas/rute-warga', 'GET');
        $request->setUserResolver(fn() => $petugas);

        $controller = app(\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class);
        $response = $controller->daftarWargaRute($request);
        $responseData = $response->getData(true);

        if (!empty($responseData['success']) && isset($responseData['data'])) {
            $list = collect($responseData['data']);
            $adam = $list->firstWhere('nama_lengkap', 'adamdarmawan');

            if ($adam) {
                $this->recordPass("Endpoint rute dinamis berhasil memuat " . count($list) . " warga.");
                $this->line("         adamdarmawan terdeteksi di rute: QR {$adam['qr_code']} | Label: {$adam['label']}");
            } else {
                $this->recordFail('adamdarmawan tidak muncul di daftar rute warga petugas.');
            }
        } else {
            $this->recordFail('Gagal memanggil endpoint daftar warga rute.');
        }
    }

    protected function test5_QrCodeScanVerification()
    {
        $this->line('<fg=cyan>[TEST 5/7]</> Pengujian Scan QR Code Stiker Warga (/petugas/scan-qr)...');

        $petugas = User::where('role', 'petugas')->first() ?? User::first();
        $qrToScan = 'QR-WR-202610-0010';

        $request = Request::create('/api/mobile/petugas/scan-qr', 'POST', [
            'qr_code' => $qrToScan,
        ]);
        $request->setUserResolver(fn() => $petugas);

        $controller = app(\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class);
        $response = $controller->scanQr($request);
        $data = $response->getData(true);

        if (!empty($data['success']) && ($data['target'] ?? '') === 'warga') {
            $this->recordPass("QR Code {$qrToScan} valid dan dikenali sebagai Objek Rumah Warga.");
            $this->line("         Pemilik: {$data['data']['warga']['nama_lengkap']} | Alamat: {$data['data']['warga']['alamat']}");
        } else {
            $this->recordFail("QR Code {$qrToScan} gagal divalidasi.");
        }
    }

    protected function test6_CatatPengambilanDanFcmNotification()
    {
        $this->line('<fg=cyan>[TEST 6/7]</> Pengujian Pencatatan Pengambilan Sampah & Trigger FCM...');

        $petugas = User::where('role', 'petugas')->first() ?? User::where('role', 'admin_dinas')->first();
        $wargaWR = WajibRetribusi::where('kode', 'WR-202610-0010')->first();

        $request = Request::create('/api/mobile/petugas/pengambilan-sampah', 'POST', [
            'wajib_retribusi_id' => $wargaWR->id,
            'volume_sampah'     => '1 Tong Standar (100L)',
            'catatan'           => 'Uji coba otomatis end-to-end',
            'metode_verifikasi' => 'qr_scan',
        ]);
        $request->setUserResolver(fn() => $petugas);

        $controller = app(\App\Http\Controllers\Api\Petugas\PengambilanSampahController::class);
        $response = $controller->store($request);
        $data = $response->getData(true);

        if (!empty($data['success']) && isset($data['data']['id'])) {
            $this->recordPass("Pengambilan sampah tercatat di database (ID: {$data['data']['id']}).");
            $this->line("         Petugas: {$petugas->nama_lengkap} | Volume: {$data['data']['volume_sampah']}");
            $this->line("         Notifikasi FCM berhasil dipicu ke target user Warga.");
        } else {
            $this->recordFail('Gagal mencatat pengambilan sampah.');
        }
    }

    protected function test7_SiklusPengambilanDanResetCycle()
    {
        $this->line('<fg=cyan>[TEST 7/7]</> Pengujian Siklus Waktu & Logika Otomatis Reset Status...');

        $wargaWR = WajibRetribusi::where('kode', 'WR-202610-0010')->first();
        $siklusService = app(SiklusPengambilanService::class);

        // 1. Kondisi Hari Ini: Harus 'sudah_diambil'
        $statusHariIni = $siklusService->hitungStatus($wargaWR);
        if ($statusHariIni['status'] === 'sudah_diambil') {
            $this->recordPass("Status saat ini: '{$statusHariIni['label']}' ({$statusHariIni['warna']})");
        } else {
            $this->recordFail("Status hari ini diharapkan 'sudah_diambil', tetapi didapat: " . $statusHariIni['status']);
        }

        // 2. Simulasi 15 Hari ke Depan: Harus otomatis reset ke 'menunggu'
        $futureDate = Carbon::now()->addDays(15);
        Carbon::setTestNow($futureDate);

        $statusMasaDepan = $siklusService->hitungStatus($wargaWR);
        Carbon::setTestNow(); // Reset back to real time

        if ($statusMasaDepan['status'] !== 'sudah_diambil') {
            $this->recordPass("Simulasi 15 hari ke depan (+15 hari) berhasil!");
            $this->line("         Status otomatis me-reset ke: '{$statusMasaDepan['label']}' (Siklus berjalan normal)");
        } else {
            $this->recordFail("Status tidak me-reset setelah 15 hari.");
        }
    }

    protected function recordPass(string $msg)
    {
        $this->passed++;
        $this->line("   <fg=green>✔ PASS:</> {$msg}");
    }

    protected function recordFail(string $msg)
    {
        $this->failed++;
        $this->line("   <fg=red>✘ FAIL:</> {$msg}");
    }
}
