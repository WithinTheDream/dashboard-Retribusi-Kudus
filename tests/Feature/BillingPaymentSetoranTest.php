<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\Pembayaran;
use App\Models\PengajuanWajibRetribusi;
use App\Models\PenugasanWilayah;
use App\Models\Role;
use App\Models\Setoran;
use App\Models\SetoranDetail;
use App\Models\Tagihan;
use App\Models\Tarif;
use App\Models\User;
use App\Models\WajibRetribusi;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BillingPaymentSetoranTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private User $petugasA;

    private User $petugasB;

    private User $warga;

    private Kecamatan $kecA;

    private Kecamatan $kecB;

    private Desa $desaA;

    private Desa $desaB;

    private JenisRetribusi $jenisA;

    private JenisRetribusi $jenisNoTarif;

    private WajibRetribusi $wrA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $bendRole = Role::where('name', 'bendahara')->firstOrFail();
        $petRole = Role::where('name', 'petugas')->firstOrFail();
        $usrRole = Role::where('name', 'user')->firstOrFail();

        $this->bendahara = User::create([
            'nama_lengkap' => 'Bendahara',
            'username' => 'bendahara_t',
            'email' => 'bendahara@test.local',
            'no_hp' => '081200010001',
            'password' => Hash::make('password123'),
            'role' => 'bendahara',
            'role_id' => $bendRole->id,
        ]);

        $this->petugasA = User::create([
            'nama_lengkap' => 'Petugas A',
            'username' => 'petugas_a',
            'email' => 'petugasa@test.local',
            'no_hp' => '081200010002',
            'password' => Hash::make('password123'),
            'role' => 'petugas',
            'role_id' => $petRole->id,
        ]);

        $this->petugasB = User::create([
            'nama_lengkap' => 'Petugas B',
            'username' => 'petugas_b',
            'email' => 'petugasb@test.local',
            'no_hp' => '081200010003',
            'password' => Hash::make('password123'),
            'role' => 'petugas',
            'role_id' => $petRole->id,
        ]);

        $this->warga = User::create([
            'nama_lengkap' => 'Warga A',
            'username' => 'warga_a',
            'email' => 'wargaa@test.local',
            'no_hp' => '081200010004',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'role_id' => $usrRole->id,
        ]);

        $this->kecA = Kecamatan::create(['kecamatan' => 'Bae']);
        $this->kecB = Kecamatan::create(['kecamatan' => 'Dawe']);
        $this->desaA = Desa::create(['kec_id' => $this->kecA->id, 'desa' => 'Dersalam']);
        $this->desaB = Desa::create(['kec_id' => $this->kecB->id, 'desa' => 'Colo']);

        $this->jenisA = JenisRetribusi::create(['kode' => 'RT', 'nama' => 'Rumah Tangga']);
        $this->jenisNoTarif = JenisRetribusi::create(['kode' => 'IND', 'nama' => 'Industri']);

        // Old inactive tariff (should be ignored) + active 2026 tariff (should be picked)
        Tarif::create([
            'jenis_retribusi_id' => $this->jenisA->id,
            'nominal' => 5000,
            'satuan' => 'bulan',
            'periode' => 2024,
            'is_aktif' => false,
        ]);
        Tarif::create([
            'jenis_retribusi_id' => $this->jenisA->id,
            'nominal' => 15000,
            'satuan' => 'bulan',
            'periode' => 2026,
            'is_aktif' => true,
        ]);

        $pengajuan = PengajuanWajibRetribusi::create([
            'nomor_pengajuan' => 'REG-TEST-0001',
            'user_id' => $this->warga->id,
            'jenis_retribusi_id' => $this->jenisA->id,
            'nik' => '3319010101900099',
            'nama_lengkap' => 'Warga A',
            'kecamatan_id' => $this->kecA->id,
            'desa_id' => $this->desaA->id,
            'alamat' => 'Jl. Dersalam',
            'rt' => '001',
            'rw' => '003',
            'latitude' => -6.80,
            'longitude' => 110.84,
            'no_hp' => '081200010004',
            'status_pengajuan' => 'disetujui',
        ]);

        $this->wrA = WajibRetribusi::create([
            'kode' => 'WR-TEST-001',
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $this->warga->id,
            'nik' => '3319010101900099',
            'nama_lengkap' => 'Warga A',
            'kecamatan_id' => $this->kecA->id,
            'desa_id' => $this->desaA->id,
            'alamat' => 'Jl. Dersalam',
            'rt' => '001',
            'rw' => '003',
            'latitude' => -6.80,
            'longitude' => 110.84,
            'no_hp' => '081200010004',
            'jenis_retribusi_id' => $this->jenisA->id,
            'status_aktif' => true,
        ]);

        // Petugas A assigned to entire Kec A (desa_id = null verifies corrective migration!)
        PenugasanWilayah::create([
            'user_id' => $this->petugasA->id,
            'kecamatan_id' => $this->kecA->id,
            'desa_id' => null,
            'rw' => null,
            'tipe_penugasan' => 'penagihan',
        ]);

        // Petugas B assigned to Kec B (different territory -> IDOR test)
        PenugasanWilayah::create([
            'user_id' => $this->petugasB->id,
            'kecamatan_id' => $this->kecB->id,
            'desa_id' => $this->desaB->id,
            'rw' => '001',
            'tipe_penugasan' => 'penagihan',
        ]);
    }

    public function test_generate_tagihan_uses_active_period_tarif_and_is_idempotent(): void
    {
        // Also add a WR with a category that has NO active tariff -> must be skipped, NOT Rp 0
        $pengajuan2 = PengajuanWajibRetribusi::create([
            'nomor_pengajuan' => 'REG-TEST-0002',
            'user_id' => $this->warga->id,
            'jenis_retribusi_id' => $this->jenisNoTarif->id,
            'nik' => '3319010101900098',
            'nama_lengkap' => 'Pabrik Tanpa Tarif',
            'kecamatan_id' => $this->kecA->id,
            'desa_id' => $this->desaA->id,
            'alamat' => 'Jl. Industri',
            'rt' => '001',
            'rw' => '001',
            'latitude' => -6.80,
            'longitude' => 110.84,
            'no_hp' => '081200010009',
            'status_pengajuan' => 'disetujui',
        ]);
        WajibRetribusi::create([
            'kode' => 'WR-TEST-002',
            'pengajuan_id' => $pengajuan2->id,
            'user_id' => $this->warga->id,
            'nik' => '3319010101900098',
            'nama_lengkap' => 'Pabrik Tanpa Tarif',
            'kecamatan_id' => $this->kecA->id,
            'desa_id' => $this->desaA->id,
            'alamat' => 'Jl. Industri',
            'rt' => '001',
            'rw' => '001',
            'latitude' => -6.80,
            'longitude' => 110.84,
            'no_hp' => '081200010009',
            'jenis_retribusi_id' => $this->jenisNoTarif->id,
            'status_aktif' => true,
        ]);

        Artisan::call('tagihan:generate', ['--month' => 9, '--year' => 2026]);
        // Repeat run must not duplicate
        Artisan::call('tagihan:generate', ['--month' => 9, '--year' => 2026]);

        $this->assertEquals(1, Tagihan::count());
        $tagihan = Tagihan::firstOrFail();
        $this->assertEquals(15000.0, $tagihan->nominal);
        $this->assertStringStartsWith('INV-202609-', $tagihan->nomor_tagihan);
    }

    public function test_petugas_tunai_payment_anti_idor_idempotency_and_cancelled_tagihan_guard(): void
    {
        $tagihan = Tagihan::create([
            'nomor_tagihan' => 'INV-202609-000001',
            'wajib_retribusi_id' => $this->wrA->id,
            'bulan' => 9,
            'tahun' => 2026,
            'nominal' => 15000,
            'status' => 'belum_bayar',
        ]);

        $cancelled = Tagihan::create([
            'nomor_tagihan' => 'INV-202608-000001',
            'wajib_retribusi_id' => $this->wrA->id,
            'bulan' => 8,
            'tahun' => 2026,
            'nominal' => 15000,
            'status' => 'dibatalkan',
        ]);

        $tokenA = $this->petugasA->createToken('m', ['petugas'])->plainTextToken;
        $tokenB = $this->petugasB->createToken('m', ['petugas'])->plainTextToken;

        // Negative IDOR: Petugas B (outside Kec A) cannot pay Kec A's tagihan -> 403
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenB)->postJson('/api/mobile/petugas/pembayaran/tunai', [
            'tagihan_id' => $tagihan->id,
        ])->assertStatus(403);

        // Negative: Cancelled tagihan cannot be paid -> 422
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenA)->postJson('/api/mobile/petugas/pembayaran/tunai', [
            'tagihan_id' => $cancelled->id,
        ])->assertStatus(422);

        // Offline sync from yesterday with idempotency_key
        $idemKey = 'offline-uuid-12345';
        $yesterday = now()->subDay()->toIso8601String();

        $res1 = $this->withToken($tokenA)->postJson('/api/mobile/petugas/pembayaran/tunai', [
            'tagihan_id' => $tagihan->id,
            'tanggal_bayar' => $yesterday,
            'idempotency_key' => $idemKey,
        ])->assertOk();
        $this->assertFalse($res1->json('idempotent'));

        // Duplicate sync retry with same idempotency_key returns 200 idempotent without creating 2nd payment
        $res2 = $this->withToken($tokenA)->postJson('/api/mobile/petugas/pembayaran/tunai', [
            'tagihan_id' => $tagihan->id,
            'tanggal_bayar' => $yesterday,
            'idempotency_key' => $idemKey,
        ])->assertOk();
        $this->assertTrue($res2->json('idempotent'));
        $this->assertEquals(1, Pembayaran::count());

        // Setoran rekap MUST include yesterday's offline-synced cash!
        $rekap = $this->withToken($tokenA)->getJson('/api/mobile/petugas/setoran/rekap')->assertOk();
        $this->assertEquals(1, $rekap->json('data.jumlah_transaksi'));
        $this->assertEquals(1, $rekap->json('data.transaksi_hari_sebelumnya'));
        $this->assertEquals(15000, $rekap->json('data.total_uang'));

        // Submit Setoran #1
        $submit1 = $this->withToken($tokenA)->postJson('/api/mobile/petugas/setoran/submit')->assertOk();
        $setoran1Id = $submit1->json('data.id');

        // Bendahara rejects Setoran #1 without catatan -> validation error
        $this->actingAs($this->bendahara)->post("/admin/setoran/{$setoran1Id}/verify", [
            'status_setoran' => 'ditolak',
        ])->assertSessionHasErrors('catatan');

        // Bendahara rejects Setoran #1 WITH catatan -> releases payment while keeping Setoran #1 history!
        $this->actingAs($this->bendahara)->post("/admin/setoran/{$setoran1Id}/verify", [
            'status_setoran' => 'ditolak',
            'catatan' => 'Selisih fisik Rp 5.000',
        ])->assertRedirect('/admin/setoran');

        $this->assertEquals('ditolak', Setoran::findOrFail($setoran1Id)->status_setoran);
        $this->assertEquals(1, SetoranDetail::where('setoran_id', $setoran1Id)->count());
        $this->assertFalse((bool) Pembayaran::firstOrFail()->is_setor);

        // Petugas A re-submits the EXACT same payment in Setoran #2!
        $this->app['auth']->forgetGuards();
        $submit2 = $this->withToken($tokenA)->postJson('/api/mobile/petugas/setoran/submit')->assertOk();
        $setoran2Id = $submit2->json('data.id');
        $this->assertNotEquals($setoran1Id, $setoran2Id);

        // Bendahara accepts Setoran #2
        $this->actingAs($this->bendahara)->post("/admin/setoran/{$setoran2Id}/verify", [
            'status_setoran' => 'diterima',
            'catatan' => 'Uang fisik cocok',
        ])->assertRedirect('/admin/setoran');

        $this->assertEquals('diterima', Setoran::findOrFail($setoran2Id)->status_setoran);

        // Re-verifying an already accepted setoran must NOT overwrite status
        $this->actingAs($this->bendahara)->post("/admin/setoran/{$setoran2Id}/verify", [
            'status_setoran' => 'ditolak',
            'catatan' => 'Coba ubah ulang',
        ])->assertRedirect("/admin/setoran/{$setoran2Id}");
        $this->assertEquals('diterima', Setoran::findOrFail($setoran2Id)->status_setoran);
    }

    public function test_admin_payment_reversal_reverts_tagihan_and_writes_audit_log(): void
    {
        $tagihan = Tagihan::create([
            'nomor_tagihan' => 'INV-202610-000001',
            'wajib_retribusi_id' => $this->wrA->id,
            'bulan' => 10,
            'tahun' => 2026,
            'nominal' => 15000,
            'status' => 'lunas',
        ]);

        $pembayaran = Pembayaran::create([
            'nomor_pembayaran' => 'BYR-TEST-0001',
            'tagihan_id' => $tagihan->id,
            'user_id' => $this->bendahara->id,
            'nominal_bayar' => 15000,
            'metode_pembayaran' => 'transfer',
            'status_pembayaran' => 'valid',
            'waktu_bayar' => now(),
            'is_setor' => true,
        ]);

        $this->actingAs($this->bendahara)
            ->delete("/admin/pembayaran/{$pembayaran->id}", ['alasan_batal' => 'Salah input tagihan'])
            ->assertRedirect('/admin/pembayaran');

        // Record is preserved as 'dibatalkan' (not hard-deleted) & tagihan reverted to 'belum_bayar'
        $this->assertEquals('dibatalkan', $pembayaran->fresh()->status_pembayaran);
        $this->assertEquals('belum_bayar', $tagihan->fresh()->status);
        $this->assertTrue(AuditLog::where('action', 'cancel_reversal')->where('auditable_id', $pembayaran->id)->exists());
    }
}
