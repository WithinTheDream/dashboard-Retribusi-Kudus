<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\DeviceToken;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\Pembayaran;
use App\Models\PengajuanWajibRetribusi;
use App\Models\PenugasanWilayah;
use App\Models\Role;
use App\Models\Tagihan;
use App\Models\Tps;
use App\Models\User;
use App\Models\WajibRetribusi;
use App\Services\FcmNotificationService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MidtransTpsFcmTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    private User $otherWarga;

    private User $petugasPengambilan;

    private User $petugasPenagihanOnly;

    private Kecamatan $kec;

    private Desa $desa;

    private Tps $tps;

    private WajibRetribusi $wr;

    private Tagihan $tagihan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $usrRole = Role::where('name', 'user')->firstOrFail();
        $petRole = Role::where('name', 'petugas')->firstOrFail();

        $this->warga = User::create([
            'nama_lengkap' => 'Warga Midtrans',
            'username' => 'warga_mt',
            'email' => 'wargamt@test.local',
            'no_hp' => '081211112222',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'role_id' => $usrRole->id,
        ]);

        $this->otherWarga = User::create([
            'nama_lengkap' => 'Warga Lain',
            'username' => 'warga_lain',
            'email' => 'wargalain@test.local',
            'no_hp' => '081211112223',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'role_id' => $usrRole->id,
        ]);

        $this->petugasPengambilan = User::create([
            'nama_lengkap' => 'Petugas Angkut',
            'username' => 'petugas_angkut',
            'email' => 'angkut@test.local',
            'no_hp' => '081211112224',
            'password' => Hash::make('password123'),
            'role' => 'petugas',
            'role_id' => $petRole->id,
        ]);

        $this->petugasPenagihanOnly = User::create([
            'nama_lengkap' => 'Petugas Tagih',
            'username' => 'petugas_tagih',
            'email' => 'tagih@test.local',
            'no_hp' => '081211112225',
            'password' => Hash::make('password123'),
            'role' => 'petugas',
            'role_id' => $petRole->id,
        ]);

        $this->kec = Kecamatan::create(['kecamatan' => 'Kota Kudus']);
        $this->desa = Desa::create(['kec_id' => $this->kec->id, 'desa' => 'Barongan']);
        $jenis = JenisRetribusi::create(['kode' => 'RT', 'nama' => 'Rumah Tangga']);

        $this->tps = Tps::create([
            'kode_tps' => 'TPS-KDS-01',
            'nama_tps' => 'TPS Barongan',
            'alamat' => 'Jl. Barongan Raya',
            'kecamatan_id' => $this->kec->id,
            'desa_id' => $this->desa->id,
            'latitude' => -6.805,
            'longitude' => 110.842,
            'jadwal_hari' => 'Senin, Rabu, Jumat',
            'interval_hari' => 2,
            'status_aktif' => true,
        ]);

        $pengajuan = PengajuanWajibRetribusi::create([
            'nomor_pengajuan' => 'REG-MT-001',
            'user_id' => $this->warga->id,
            'jenis_retribusi_id' => $jenis->id,
            'nik' => '3319010101900777',
            'nama_lengkap' => 'Warga Midtrans',
            'kecamatan_id' => $this->kec->id,
            'desa_id' => $this->desa->id,
            'alamat' => 'Jl. Barongan 12',
            'rt' => '001',
            'rw' => '001',
            'latitude' => -6.806,
            'longitude' => 110.843,
            'no_hp' => '081211112222',
            'status_pengajuan' => 'disetujui',
        ]);

        $this->wr = WajibRetribusi::create([
            'kode' => 'WR-MT-001',
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $this->warga->id,
            'nik' => '3319010101900777',
            'nama_lengkap' => 'Warga Midtrans',
            'kecamatan_id' => $this->kec->id,
            'desa_id' => $this->desa->id,
            'alamat' => 'Jl. Barongan 12',
            'rt' => '001',
            'rw' => '001',
            'latitude' => -6.806,
            'longitude' => 110.843,
            'no_hp' => '081211112222',
            'jenis_retribusi_id' => $jenis->id,
            'tps_id' => $this->tps->id,
            'status_aktif' => true,
        ]);

        $this->tagihan = Tagihan::create([
            'nomor_tagihan' => 'INV-202609-000099',
            'wajib_retribusi_id' => $this->wr->id,
            'bulan' => 9,
            'tahun' => 2026,
            'nominal' => 25000,
            'status' => 'belum_bayar',
        ]);

        PenugasanWilayah::create([
            'user_id' => $this->petugasPengambilan->id,
            'kecamatan_id' => $this->kec->id,
            'desa_id' => $this->desa->id,
            'rw' => null,
            'tipe_penugasan' => 'pengambilan',
        ]);

        PenugasanWilayah::create([
            'user_id' => $this->petugasPenagihanOnly->id,
            'kecamatan_id' => $this->kec->id,
            'desa_id' => $this->desa->id,
            'rw' => null,
            'tipe_penugasan' => 'penagihan',
        ]);
    }

    public function test_midtrans_snap_webhook_signature_idempotency_and_refund(): void
    {
        Config::set('services.midtrans.server_key', 'SB-Mid-server-TESTKEY123');
        Config::set('services.midtrans.is_production', false);
        Config::set('services.midtrans.snap_url', 'https://app.sandbox.midtrans.com/snap/v1/transactions');
        Config::set('services.midtrans.api_url', 'https://api.sandbox.midtrans.com');

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-abc',
            ], 201),
        ]);

        $wargaToken = $this->warga->createToken('m', ['user'])->plainTextToken;
        $otherToken = $this->otherWarga->createToken('m', ['user'])->plainTextToken;

        // IDOR negative: other warga cannot create snap token for this tagihan
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->postJson('/api/mobile/warga/pembayaran/midtrans/snap-token', [
            'tagihan_id' => $this->tagihan->id,
        ])->assertStatus(403);

        // Create snap token
        $this->app['auth']->forgetGuards();
        $snapRes = $this->withToken($wargaToken)->postJson('/api/mobile/warga/pembayaran/midtrans/snap-token', [
            'tagihan_id' => $this->tagihan->id,
        ])->assertStatus(201);

        $orderId = $snapRes->json('data.order_id');
        $this->assertEquals(25000, $snapRes->json('data.gross_amount'));

        // Webhook with invalid signature -> 403
        $this->postJson('/api/midtrans/webhook', [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '25000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-sig',
        ])->assertStatus(403);

        // Valid SHA-512 signature settlement webhook
        $validSig = hash('sha512', $orderId.'200'.'25000.00'.'SB-Mid-server-TESTKEY123');
        $webhookPayload = [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '25000.00',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'transaction_id' => 'mt-tx-001',
            'signature_key' => $validSig,
        ];

        $this->postJson('/api/midtrans/webhook', $webhookPayload)
            ->assertOk()
            ->assertJsonPath('data.paid', true)
            ->assertJsonPath('data.idempotent', false);

        $this->assertEquals('lunas', $this->tagihan->fresh()->status);
        $this->assertEquals(1, Pembayaran::where('tagihan_id', $this->tagihan->id)->valid()->count());

        // Duplicate webhook must be idempotent (zero duplicate Pembayaran)
        $this->postJson('/api/midtrans/webhook', $webhookPayload)
            ->assertOk()
            ->assertJsonPath('data.idempotent', true);
        $this->assertEquals(1, Pembayaran::where('tagihan_id', $this->tagihan->id)->valid()->count());

        // Refund webhook reverses payment & reverts tagihan
        $refundPayload = array_merge($webhookPayload, ['transaction_status' => 'refund']);
        $this->postJson('/api/midtrans/webhook', $refundPayload)->assertOk();
        $this->assertEquals('belum_bayar', $this->tagihan->fresh()->status);
        $this->assertEquals('dibatalkan', Pembayaran::firstOrFail()->status_pembayaran);
    }

    public function test_tps_rute_qr_scan_pengambilan_and_warga_dashboard_end_to_end(): void
    {
        Storage::fake('public');

        $angkutToken = $this->petugasPengambilan->createToken('m', ['petugas'])->plainTextToken;
        $tagihToken = $this->petugasPenagihanOnly->createToken('m', ['petugas'])->plainTextToken;
        $wargaToken = $this->warga->createToken('m', ['user'])->plainTextToken;

        // Separation of duties: petugas with 'penagihan' only cannot scan pengambilan QR -> 403
        $this->app['auth']->forgetGuards();
        $this->withToken($tagihToken)->postJson('/api/mobile/petugas/scan-qr', [
            'qr_code' => $this->wr->qr_code,
        ])->assertStatus(403);

        // Invalid QR returns 404
        $this->app['auth']->forgetGuards();
        $this->withToken($angkutToken)->postJson('/api/mobile/petugas/scan-qr', [
            'qr_code' => 'INVALID-QR-999',
        ])->assertStatus(404);

        // Fetch TPS & Rute Warga
        $this->app['auth']->forgetGuards();
        $this->withToken($angkutToken)->getJson('/api/mobile/petugas/tps')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($angkutToken)->getJson("/api/mobile/petugas/rute-warga?tps_id={$this->tps->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Scan valid WR QR
        $this->withToken($angkutToken)->postJson('/api/mobile/petugas/scan-qr', [
            'qr_code' => $this->wr->qr_code,
        ])->assertOk()->assertJsonPath('target', 'warga');

        // Record pickup with photo upload
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $photo = UploadedFile::fake()->createWithContent('bukti.png', $pngBytes);
        $this->withToken($angkutToken)->post('/api/mobile/petugas/pengambilan-sampah', [
            'wajib_retribusi_id' => $this->wr->id,
            'volume_sampah' => 'normal',
            'catatan' => 'Sudah diangkut bersih',
            'metode_verifikasi' => 'qr_scan',
            'foto_bukti' => $photo,
        ], ['Accept' => 'application/json'])->assertStatus(201);

        // Duplicate same-day pickup rejected with 409
        $this->withToken($angkutToken)->postJson('/api/mobile/petugas/pengambilan-sampah', [
            'wajib_retribusi_id' => $this->wr->id,
            'volume_sampah' => 'normal',
        ])->assertStatus(409);

        // Warga dashboard includes full profile, email, QR, info_tps, status_pengambilan, riwayat_pengambilan
        $this->app['auth']->forgetGuards();
        $dash = $this->withToken($wargaToken)->getJson('/api/mobile/warga/dashboard')->assertOk();
        $dash->assertJsonPath('data.warga_qr_code', $this->wr->qr_code);
        $dash->assertJsonPath('data.profil.email', $this->warga->email);
        $dash->assertJsonPath('data.info_tps.kode_tps', 'TPS-KDS-01');
        $dash->assertJsonPath('data.rumah_diambil_hari_ini', true);
        $dash->assertJsonCount(1, 'data.riwayat_pengambilan');
    }

    public function test_fcm_token_ownership_transfer_revocation_and_preferences(): void
    {
        $token1 = $this->warga->createToken('m', ['user'])->plainTextToken;
        $token2 = $this->otherWarga->createToken('m', ['user'])->plainTextToken;
        $sharedDeviceToken = 'fcm-device-token-xyz-001';

        // Register token on warga 1
        $this->app['auth']->forgetGuards();
        $this->withToken($token1)->postJson('/api/mobile/fcm-token', [
            'fcm_token' => $sharedDeviceToken,
            'platform' => 'android',
        ])->assertOk();
        $this->assertEquals($this->warga->id, DeviceToken::where('token', $sharedDeviceToken)->firstOrFail()->user_id);

        // Login/register same physical device on warga 2 -> ownership transfers cleanly (no cross-user leak!)
        $this->app['auth']->forgetGuards();
        $this->withToken($token2)->postJson('/api/mobile/fcm-token', [
            'fcm_token' => $sharedDeviceToken,
            'platform' => 'android',
        ])->assertOk();
        $this->assertEquals($this->otherWarga->id, DeviceToken::where('token', $sharedDeviceToken)->firstOrFail()->user_id);
        $this->assertEquals(1, DeviceToken::where('token', $sharedDeviceToken)->count());

        // Update notification preferences & verify FcmNotificationService honors them
        $this->withToken($token2)->putJson('/api/mobile/notification-preferences', [
            'notif_tagihan' => false,
        ])->assertOk()->assertJsonPath('data.notif_tagihan', false);

        $fcmService = app(FcmNotificationService::class);
        $this->assertFalse($fcmService->isNotificationAllowed($this->otherWarga->id, FcmNotificationService::TYPE_TAGIHAN));
        $this->assertTrue($fcmService->isNotificationAllowed($this->otherWarga->id, FcmNotificationService::TYPE_STATUS));

        // Revoke token on logout
        $this->withToken($token2)->deleteJson('/api/mobile/fcm-token', [
            'fcm_token' => $sharedDeviceToken,
        ])->assertOk();
        $this->assertEquals(0, DeviceToken::where('token', $sharedDeviceToken)->count());
    }
}
