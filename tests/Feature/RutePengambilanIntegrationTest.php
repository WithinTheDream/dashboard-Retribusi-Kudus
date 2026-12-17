<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\PengajuanWajibRetribusi;
use App\Models\PengambilanSampah;
use App\Models\PenugasanWilayah;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\Tps;
use App\Models\User;
use App\Models\WajibRetribusi;
use App\Services\SiklusPengambilanService;
use App\Services\TpsAssignmentService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RutePengambilanIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private Kecamatan $kecBae;

    private Kecamatan $kecDawe;

    private Desa $desaDersalam;

    private Desa $desaKarangbener;

    private Desa $desaColo;

    private JenisRetribusi $jenis;

    private Tps $tpsBae1;

    private Tps $tpsBae2;

    private Tps $tpsDawe;

    private Tps $tpsInactive;

    private User $petugasBae;

    private User $petugasPenagihanOnly;

    private User $wargaUser;

    private User $adminDinas;

    private User $pimpinan;

    private User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $roles = Role::pluck('id', 'name');

        $this->kecBae = Kecamatan::create(['kecamatan' => 'Bae']);
        $this->kecDawe = Kecamatan::create(['kecamatan' => 'Dawe']);
        $this->desaDersalam = Desa::create(['kec_id' => $this->kecBae->id, 'desa' => 'Dersalam']);
        $this->desaKarangbener = Desa::create(['kec_id' => $this->kecBae->id, 'desa' => 'Karangbener']);
        $this->desaColo = Desa::create(['kec_id' => $this->kecDawe->id, 'desa' => 'Colo']);
        $this->jenis = JenisRetribusi::create(['kode' => 'RT', 'nama' => 'Rumah Tangga']);

        $this->tpsBae1 = Tps::create([
            'kode_tps' => 'TPS-BAE-01',
            'nama_tps' => 'TPS Dersalam',
            'alamat' => 'Jl. Dersalam 1',
            'kecamatan_id' => $this->kecBae->id,
            'desa_id' => $this->desaDersalam->id,
            'latitude' => -6.7850,
            'longitude' => 110.8580,
            'interval_hari' => 2,
            'status_aktif' => true,
        ]);

        $this->tpsBae2 = Tps::create([
            'kode_tps' => 'TPS-BAE-02',
            'nama_tps' => 'TPS Karangbener',
            'alamat' => 'Jl. Karangbener 2',
            'kecamatan_id' => $this->kecBae->id,
            'desa_id' => $this->desaKarangbener->id,
            'latitude' => -6.7950,
            'longitude' => 110.8700,
            'interval_hari' => 3,
            'status_aktif' => true,
        ]);

        $this->tpsInactive = Tps::create([
            'kode_tps' => 'TPS-BAE-OFF',
            'nama_tps' => 'TPS Nonaktif Bae',
            'alamat' => 'Jl. Nonaktif',
            'kecamatan_id' => $this->kecBae->id,
            'desa_id' => $this->desaDersalam->id,
            'latitude' => -6.7851,
            'longitude' => 110.8581,
            'interval_hari' => 2,
            'status_aktif' => false,
        ]);

        $this->tpsDawe = Tps::create([
            'kode_tps' => 'TPS-DAWE-01',
            'nama_tps' => 'TPS Colo Dawe',
            'alamat' => 'Jl. Muria Colo',
            'kecamatan_id' => $this->kecDawe->id,
            'desa_id' => $this->desaColo->id,
            'latitude' => -6.6675,
            'longitude' => 110.8923,
            'interval_hari' => 3,
            'status_aktif' => true,
        ]);

        $this->petugasBae = $this->makeUser('petugas_bae', 'petugas', $roles['petugas']);
        $this->petugasPenagihanOnly = $this->makeUser('petugas_tagih_only', 'petugas', $roles['petugas']);
        $this->wargaUser = $this->makeUser('warga_test', 'user', $roles['user']);
        $this->adminDinas = $this->makeUser('admin_dinas_test', 'admin_dinas', $roles['admin_dinas']);
        $this->pimpinan = $this->makeUser('pimpinan_test', 'pimpinan', $roles['pimpinan']);
        $this->bendahara = $this->makeUser('bendahara_test', 'bendahara', $roles['bendahara']);

        PenugasanWilayah::create([
            'user_id' => $this->petugasBae->id,
            'kecamatan_id' => $this->kecBae->id,
            'desa_id' => null,
            'rw' => null,
            'tipe_penugasan' => 'keduanya',
        ]);

        PenugasanWilayah::create([
            'user_id' => $this->petugasPenagihanOnly->id,
            'kecamatan_id' => $this->kecBae->id,
            'desa_id' => null,
            'rw' => null,
            'tipe_penugasan' => 'penagihan',
        ]);
    }

    public function test_siklus_priority_rules_global_vs_tps_override_vs_menit_mode(): void
    {
        $service = app(SiklusPengambilanService::class);

        // 1. Default tanpa SystemSetting -> pakai tps.interval_hari (sumber: tps_default)
        $resDefault = $service->resolveInterval($this->tpsBae2);
        $this->assertEquals(3, $resDefault['nilai']);
        $this->assertEquals('hari', $resDefault['satuan']);
        $this->assertEquals('tps_default', $resDefault['sumber']);

        // 2. Setelah global setting diset (7 hari) -> TPS tanpa override ikut global
        SystemSetting::set('siklus_pengambilan_nilai', 7, 'integer', 'pengambilan');
        SystemSetting::set('siklus_pengambilan_satuan', 'hari', 'string', 'pengambilan');
        $resGlobal = $service->resolveInterval($this->tpsBae2);
        $this->assertEquals(7, $resGlobal['nilai']);
        $this->assertEquals('global', $resGlobal['sumber']);

        // 3. Override eksplisit per TPS (interval_override_hari = 4) menang di atas global mode hari
        $this->tpsBae2->update(['interval_override_hari' => 4]);
        $resOverride = $service->resolveInterval($this->tpsBae2->fresh());
        $this->assertEquals(4, $resOverride['nilai']);
        $this->assertEquals('tps_override', $resOverride['sumber']);

        // 4. Mode simulasi menit (satuan = menit) selalu memakai nilai global menit
        SystemSetting::set('siklus_pengambilan_nilai', 5, 'integer', 'pengambilan');
        SystemSetting::set('siklus_pengambilan_satuan', 'menit', 'string', 'pengambilan');
        $resMenit = $service->resolveInterval($this->tpsBae2->fresh());
        $this->assertEquals(5, $resMenit['nilai']);
        $this->assertEquals('menit', $resMenit['satuan']);
        $this->assertEquals('global_menit', $resMenit['sumber']);
    }

    public function test_tps_auto_clustering_uses_active_eligible_tps_and_respects_manual_assignment(): void
    {
        $assigner = app(TpsAssignmentService::class);

        // Hanya TPS aktif di desa sama (tpsInactive lebih dekat tetapi nonaktif -> harus diabaikan!)
        $pickedDesa = $assigner->findEligibleTps(-6.7851, 110.8581, $this->kecBae->id, $this->desaDersalam->id);
        $this->assertNotNull($pickedDesa);
        $this->assertEquals($this->tpsBae1->id, $pickedDesa->id);

        // Koordinat kosong tetap fallback aman ke TPS aktif di wilayah yang sama
        $pickedNoCoord = $assigner->findEligibleTps(null, null, $this->kecBae->id, $this->desaKarangbener->id);
        $this->assertEquals($this->tpsBae2->id, $pickedNoCoord?->id);

        // Kecamatan tanpa TPS aktif -> return null (tidak pernah melompati kecamatan!)
        $kecKosong = Kecamatan::create(['kecamatan' => 'Jekulo']);
        $this->assertNull($assigner->findEligibleTps(-6.80, 110.90, $kecKosong->id, null));

        // Penugasan manual tidak boleh ditimpa saat force=false
        $wr = $this->makeWr('WR-MANUAL-1', $this->kecBae, $this->desaDersalam, $this->tpsBae2, -6.7851, 110.8581);
        $kept = $assigner->assignForWajibRetribusi($wr, false);
        $this->assertEquals($this->tpsBae2->id, $kept?->id);
        $this->assertEquals($this->tpsBae2->id, $wr->fresh()->tps_id);
    }

    public function test_tps_progress_haversine_rute_warga_four_level_priority_and_detail_endpoints(): void
    {
        SystemSetting::set('siklus_pengambilan_nilai', 2, 'integer', 'pengambilan');
        SystemSetting::set('siklus_pengambilan_satuan', 'hari', 'string', 'pengambilan');
        SystemSetting::set('toleransi_terlambat_hari', 2, 'integer', 'pengambilan');

        $wrTerlambat = $this->makeWr('WR-LATE', $this->kecBae, $this->desaDersalam, $this->tpsBae1, -6.7855, 110.8585);
        $wrBelumPernah = $this->makeWr('WR-NEW', $this->kecBae, $this->desaDersalam, $this->tpsBae1, -6.7856, 110.8586);
        $wrMenunggu = $this->makeWr('WR-WAIT', $this->kecBae, $this->desaDersalam, $this->tpsBae1, -6.7857, 110.8587);
        $wrSudah = $this->makeWr('WR-DONE', $this->kecBae, $this->desaDersalam, $this->tpsBae1, -6.7858, 110.8588);
        $this->makeWr('WR-DAWE-OUT', $this->kecDawe, $this->desaColo, $this->tpsDawe, -6.6680, 110.8925);

        // Log terlambat: 6 hari lalu (> 2 hari siklus + 2 hari toleransi)
        $this->makePickup($wrTerlambat, $this->tpsBae1, now()->subDays(6));
        // Log menunggu: 3 hari lalu (>= 2 hari siklus, < 4 hari batas terlambat)
        $this->makePickup($wrMenunggu, $this->tpsBae1, now()->subDays(3));
        // Log sudah diambil: hari ini
        $this->makePickup($wrSudah, $this->tpsBae1, now());

        $token = $this->petugasBae->createToken('m', ['petugas'])->plainTextToken;

        // 1. GET /petugas/tps dengan Haversine (dekat TPS Karangbener -> TPS-BAE-02 harus urutan pertama)
        $tpsRes = $this->withToken($token)
            ->getJson('/api/mobile/petugas/tps?lat=-6.7950&long=110.8700')
            ->assertOk()
            ->assertJsonCount(2, 'data'); // hanya 2 TPS aktif Bae (tpsInactive & tpsDawe tidak boleh muncul)

        $this->assertEquals('TPS-BAE-02', $tpsRes->json('data.0.kode_tps'));
        $this->assertEquals(0.0, $tpsRes->json('data.0.jarak_km'));

        $tps1Data = collect($tpsRes->json('data'))->firstWhere('kode_tps', 'TPS-BAE-01');
        $this->assertEquals(4, $tps1Data['total_warga']);
        $this->assertEquals(4, $tps1Data['jumlah_warga']); // backward-compatible
        $this->assertEquals(1, $tps1Data['warga_selesai']);
        $this->assertEquals(3, $tps1Data['warga_belum']);
        $this->assertEquals(1, $tps1Data['warga_terlambat']);
        $this->assertFalse($tps1Data['semua_warga_selesai']);
        $this->assertGreaterThan(0, $tps1Data['jarak_km']);

        // 2. GET /petugas/rute-warga?tps_id=... -> terurut prioritas: terlambat(1) -> belum_pernah(2) -> menunggu(3) -> sudah_diambil(4)
        $ruteRes = $this->withToken($token)
            ->getJson("/api/mobile/petugas/rute-warga?tps_id={$this->tpsBae1->id}")
            ->assertOk()
            ->assertJsonCount(4, 'data');

        $statuses = collect($ruteRes->json('data'))->pluck('status')->all();
        $this->assertEquals(['terlambat', 'belum_pernah', 'menunggu', 'sudah_diambil'], $statuses);
        $this->assertEquals([1, 2, 3, 4], collect($ruteRes->json('data'))->pluck('urutan_kunjungan')->all());
        $this->assertEquals('TPS Dersalam', $ruteRes->json('data.0.nama_tps'));
        $this->assertEquals('TPS Dersalam', $ruteRes->json('data.0.tps_nama')); // backward-compatible

        // 3. GET /petugas/tps/{tps} detail
        $this->withToken($token)
            ->getJson("/api/mobile/petugas/tps/{$this->tpsBae1->id}")
            ->assertOk()
            ->assertJsonPath('data.total_warga', 4)
            ->assertJsonPath('data.warga_terlambat', 1);

        // TPS di luar wilayah -> 403, TPS nonaktif -> 404
        $this->withToken($token)->getJson("/api/mobile/petugas/tps/{$this->tpsDawe->id}")->assertStatus(403);
        $this->withToken($token)->getJson("/api/mobile/petugas/tps/{$this->tpsInactive->id}")->assertStatus(404);
    }

    public function test_manual_fallback_and_direct_tps_pickup_enforce_security_antiduplicate_and_history(): void
    {
        $wrBae = $this->makeWr('WR-BAE-MAN', $this->kecBae, $this->desaDersalam, $this->tpsBae1, -6.7855, 110.8585);
        $wrDawe = $this->makeWr('WR-DAWE-MAN', $this->kecDawe, $this->desaColo, $this->tpsDawe, -6.6680, 110.8925);

        $baeToken = $this->petugasBae->createToken('m', ['petugas'])->plainTextToken;
        $tagihOnlyToken = $this->petugasPenagihanOnly->createToken('m', ['petugas'])->plainTextToken;
        $wargaToken = $this->wargaUser->createToken('m', ['user'])->plainTextToken;

        // 1. Unauthorized (no token -> 401) & Cross-role (warga -> 403)
        $this->getJson('/api/mobile/petugas/pengambilan-sampah')->assertStatus(401);
        $this->app['auth']->forgetGuards();
        $this->withToken($wargaToken)->getJson('/api/mobile/petugas/pengambilan-sampah')->assertStatus(403);
        $this->app['auth']->forgetGuards();
        $this->withToken($wargaToken)->getJson("/api/mobile/petugas/tps/{$this->tpsBae1->id}")->assertStatus(403);

        // 2. Penagihan-only petugas ditolak (403) untuk riwayat & manual pickup
        $this->app['auth']->forgetGuards();
        $this->withToken($tagihOnlyToken)->getJson('/api/mobile/petugas/pengambilan-sampah')->assertStatus(403);
        $this->withToken($tagihOnlyToken)->postJson('/api/mobile/petugas/pengambilan-sampah', [
            'wajib_retribusi_id' => $wrBae->id,
            'volume_sampah' => 'normal',
            'metode_verifikasi' => 'manual',
        ])->assertStatus(403);

        // 3. Fallback manual lintas wilayah (Petugas Bae coba catat WR Dawe) -> WAJIB 403!
        $this->app['auth']->forgetGuards();
        $this->withToken($baeToken)->postJson('/api/mobile/petugas/pengambilan-sampah', [
            'wajib_retribusi_id' => $wrDawe->id,
            'volume_sampah' => 'normal',
            'metode_verifikasi' => 'manual',
        ])->assertStatus(403);

        // 4. Scan QR dengan konteks TPS berbeda dalam wilayah sama -> 200 dengan sesuai_tps_rute = false
        $this->withToken($baeToken)->postJson('/api/mobile/petugas/scan-qr', [
            'qr_code' => $wrBae->qr_code,
            'tps_id' => $this->tpsBae2->id,
        ])->assertOk()->assertJsonPath('data.sesuai_tps_rute', false);

        // Scan QR dengan konteks tps_id luar wilayah -> 403
        $this->withToken($baeToken)->postJson('/api/mobile/petugas/scan-qr', [
            'qr_code' => $wrBae->qr_code,
            'tps_id' => $this->tpsDawe->id,
        ])->assertStatus(403);

        // 5. Fallback manual valid untuk WR dalam wilayah -> 201, ulangi hari sama -> 409
        $this->withToken($baeToken)->postJson('/api/mobile/petugas/pengambilan-sampah', [
            'wajib_retribusi_id' => $wrBae->id,
            'tps_id' => $this->tpsBae1->id,
            'volume_sampah' => 'penuh',
            'metode_verifikasi' => 'manual',
            'catatan' => 'Stiker QR rusak',
        ])->assertStatus(201)->assertJsonPath('data.metode_verifikasi', 'manual');

        $this->withToken($baeToken)->postJson('/api/mobile/petugas/pengambilan-sampah', [
            'wajib_retribusi_id' => $wrBae->id,
            'volume_sampah' => 'normal',
            'metode_verifikasi' => 'manual',
        ])->assertStatus(409);

        // 6. Pencatatan langsung TPS tetap berjalan -> 201
        $this->withToken($baeToken)->postJson('/api/mobile/petugas/pengambilan-sampah', [
            'tps_id' => $this->tpsBae1->id,
            'volume_sampah' => 'sangat_penuh',
            'metode_verifikasi' => 'manual',
        ])->assertStatus(201)->assertJsonPath('data.tipe_target', 'tps');

        // 7. GET /petugas/pengambilan-sampah mengembalikan 2 riwayat hari ini (1 warga + 1 tps)
        $this->withToken($baeToken)
            ->getJson('/api/mobile/petugas/pengambilan-sampah?hari_ini=1')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertTrue(
            AuditLog::where('module', 'pengambilan_sampah')->exists()
        );
    }

    public function test_admin_pengaturan_siklus_enforces_least_privilege_and_logs_audit(): void
    {
        // Bendahara tanpa pengaturan.view -> 403
        $this->actingAs($this->bendahara)->get('/admin/pengaturan')->assertStatus(403);

        // Pimpinan punya pengaturan.view (200), tapi TIDAK punya pengaturan.update (403)
        $this->actingAs($this->pimpinan)->get('/admin/pengaturan')->assertOk();
        $this->actingAs($this->pimpinan)->post('/admin/pengaturan', [
            'siklus_pengambilan_nilai' => 7,
            'siklus_pengambilan_satuan' => 'hari',
            'toleransi_terlambat_hari' => 2,
        ])->assertStatus(403);

        // Admin Dinas dapat mengubah siklus global & override per TPS + tercatat AuditLog
        $this->actingAs($this->adminDinas)->post('/admin/pengaturan', [
            'siklus_pengambilan_nilai' => 7,
            'siklus_pengambilan_satuan' => 'hari',
            'toleransi_terlambat_hari' => 2,
            'tps_override' => [
                $this->tpsBae1->id => 3,
                $this->tpsBae2->id => '',
            ],
        ])->assertRedirect('/admin/pengaturan');

        $this->assertEquals(7, SystemSetting::get('siklus_pengambilan_nilai'));
        $this->assertEquals(3, $this->tpsBae1->fresh()->interval_override_hari);
        $this->assertNull($this->tpsBae2->fresh()->interval_override_hari);
        $this->assertTrue(AuditLog::where('module', 'pengaturan_siklus')->exists());
    }

    private function makeUser(string $username, string $role, int $roleId): User
    {
        return User::create([
            'nama_lengkap' => ucfirst(str_replace('_', ' ', $username)),
            'username' => $username,
            'email' => "{$username}@test.local",
            'no_hp' => '0812'.rand(10000000, 99999999),
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'role_id' => $roleId,
        ]);
    }

    private function makeWr(
        string $kode,
        Kecamatan $kec,
        Desa $desa,
        ?Tps $tps,
        ?float $lat,
        ?float $lng
    ): WajibRetribusi {
        $pengajuan = PengajuanWajibRetribusi::create([
            'nomor_pengajuan' => 'REG-'.$kode,
            'user_id' => $this->wargaUser->id,
            'jenis_retribusi_id' => $this->jenis->id,
            'nik' => '3319'.str_pad((string) rand(1, 999999999999), 12, '0', STR_PAD_LEFT),
            'nama_lengkap' => 'Warga '.$kode,
            'kecamatan_id' => $kec->id,
            'desa_id' => $desa->id,
            'alamat' => 'Jl. Test '.$kode,
            'rt' => '001',
            'rw' => '001',
            'latitude' => $lat ?? -6.80,
            'longitude' => $lng ?? 110.85,
            'no_hp' => '081234567890',
            'status_pengajuan' => 'disetujui',
        ]);

        return WajibRetribusi::create([
            'kode' => $kode,
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $this->wargaUser->id,
            'nik' => $pengajuan->nik,
            'nama_lengkap' => $pengajuan->nama_lengkap,
            'kecamatan_id' => $kec->id,
            'desa_id' => $desa->id,
            'alamat' => $pengajuan->alamat,
            'rt' => '001',
            'rw' => '001',
            'latitude' => $lat,
            'longitude' => $lng,
            'no_hp' => '081234567890',
            'jenis_retribusi_id' => $this->jenis->id,
            'tps_id' => $tps?->id,
            'status_aktif' => true,
        ]);
    }

    private function makePickup(WajibRetribusi $wr, Tps $tps, $waktu): void
    {
        PengambilanSampah::create([
            'tipe_target' => 'warga',
            'target_key' => 'warga:'.$wr->id,
            'wajib_retribusi_id' => $wr->id,
            'tps_id' => $tps->id,
            'petugas_id' => $this->petugasBae->id,
            'tanggal_pengambilan' => $waktu->toDateString(),
            'waktu_pengambilan' => $waktu,
            'volume_sampah' => 'normal',
            'metode_verifikasi' => 'qr_scan',
            'status_pengambilan' => 'selesai',
        ]);
    }
}
