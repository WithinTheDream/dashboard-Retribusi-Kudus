<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\DeviceToken;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\NotificationPreference;
use App\Models\Pembayaran;
use App\Models\PengajuanWajibRetribusi;
use App\Models\Role;
use App\Models\Tagihan;
use App\Models\User;
use App\Models\WajibRetribusi;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminStage3RefinementsTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $pimpinan;

    private User $bendahara;

    private Kecamatan $kecamatan;

    private Desa $desa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->superAdmin = $this->createUserWithRole('super_admin', 'super@kudus.test');
        $this->pimpinan = $this->createUserWithRole('pimpinan', 'pimpinan@kudus.test');
        $this->bendahara = $this->createUserWithRole('bendahara', 'bendahara@kudus.test');

        $this->kecamatan = Kecamatan::create(['kecamatan' => 'Kota Kudus']);
        $this->desa = Desa::create(['kec_id' => $this->kecamatan->id, 'desa' => 'Barongan']);
    }

    private function createUserWithRole(string $roleName, string $email): User
    {
        $role = Role::where('name', $roleName)->firstOrFail();

        return User::create([
            'nama_lengkap' => ucfirst($roleName).' QA',
            'username' => explode('@', $email)[0].'_'.uniqid(),
            'email' => $email,
            'no_hp' => '081234567890',
            'password' => bcrypt('password123'),
            'role' => $roleName === 'super_admin' ? 'admin' : $roleName,
            'role_id' => $role->id,
        ]);
    }

    private function createWajibRetribusi(User $warga, string $kode, string $nik): WajibRetribusi
    {
        $jenis = JenisRetribusi::firstOrCreate(['kode' => 'RT-QA'], ['nama' => 'Rumah Tangga']);
        $pengajuan = PengajuanWajibRetribusi::create([
            'user_id' => $warga->id,
            'jenis_retribusi_id' => $jenis->id,
            'nomor_pengajuan' => 'PGJ-'.$kode,
            'nik' => $nik,
            'nama_lengkap' => $warga->nama_lengkap,
            'kecamatan_id' => $this->kecamatan->id,
            'desa_id' => $this->desa->id,
            'alamat' => 'Jl. QA',
            'rt' => '001',
            'rw' => '001',
            'no_hp' => '081234567890',
            'status_pengajuan' => 'disetujui',
        ]);

        return WajibRetribusi::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $warga->id,
            'kode' => $kode,
            'nik' => $nik,
            'nama_lengkap' => $warga->nama_lengkap,
            'jenis_retribusi_id' => $jenis->id,
            'kecamatan_id' => $this->kecamatan->id,
            'desa_id' => $this->desa->id,
            'alamat' => 'Jl. QA',
            'rt' => '001',
            'rw' => '001',
            'no_hp' => '081234567890',
            'status_aktif' => true,
        ]);
    }

    public function test_crud_desa_supports_create_update_delete_and_blocks_in_use_fk(): void
    {
        // Create
        $this->actingAs($this->superAdmin)
            ->post(route('admin.wilayah.desa.store', $this->kecamatan->id), ['desa' => 'Desa Baru QA'])
            ->assertRedirect(route('admin.wilayah.edit', $this->kecamatan->id))
            ->assertSessionHas('success');

        $desaBaru = Desa::where('desa', 'Desa Baru QA')->firstOrFail();

        // Duplicate validation
        $this->actingAs($this->superAdmin)
            ->post(route('admin.wilayah.desa.store', $this->kecamatan->id), ['desa' => 'Desa Baru QA'])
            ->assertSessionHasErrors('desa');

        // Update
        $this->actingAs($this->superAdmin)
            ->put(route('admin.wilayah.desa.update', $desaBaru->id), ['desa' => 'Desa Baru Diubah'])
            ->assertRedirect(route('admin.wilayah.edit', $this->kecamatan->id))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('desas', ['id' => $desaBaru->id, 'desa' => 'Desa Baru Diubah']);

        // Delete unused desa succeeds
        $this->actingAs($this->superAdmin)
            ->delete(route('admin.wilayah.desa.destroy', $desaBaru->id))
            ->assertRedirect(route('admin.wilayah.edit', $this->kecamatan->id))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('desas', ['id' => $desaBaru->id]);

        // Attach WR to existing desa -> delete must be blocked
        $warga = $this->createUserWithRole('user', 'warga-fk@kudus.test');
        $this->createWajibRetribusi($warga, 'WR-FK-001', '3319010101900099');

        $this->actingAs($this->superAdmin)
            ->delete(route('admin.wilayah.desa.destroy', $this->desa->id))
            ->assertRedirect(route('admin.wilayah.edit', $this->kecamatan->id))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('desas', ['id' => $this->desa->id]);

        // Pimpinan (read-only) blocked from mutating Desa
        $this->actingAs($this->pimpinan)
            ->post(route('admin.wilayah.desa.store', $this->kecamatan->id), ['desa' => 'Blocked'])
            ->assertForbidden();
    }

    public function test_laporan_pdf_and_csv_exclude_cancelled_tagihan_and_pembayaran(): void
    {
        $warga = $this->createUserWithRole('user', 'warga-lap@kudus.test');
        $wr = $this->createWajibRetribusi($warga, 'WR-LAP-001', '3319010101900088');
        $warga2 = $this->createUserWithRole('user', 'warga-lap2@kudus.test');
        $wr2 = $this->createWajibRetribusi($warga2, 'WR-LAP-002', '3319010101900087');

        $tagihanLunas = Tagihan::create([
            'wajib_retribusi_id' => $wr->id,
            'nomor_tagihan' => 'TAG-202609-001',
            'bulan' => 9,
            'tahun' => 2026,
            'nominal' => 25000,
            'status' => 'lunas',
            'tanggal_jatuh_tempo' => '2026-09-20',
        ]);

        Tagihan::create([
            'wajib_retribusi_id' => $wr2->id,
            'nomor_tagihan' => 'TAG-202609-002',
            'bulan' => 9,
            'tahun' => 2026,
            'nominal' => 99000,
            'status' => 'dibatalkan',
            'tanggal_jatuh_tempo' => '2026-09-20',
        ]);

        Pembayaran::create([
            'tagihan_id' => $tagihanLunas->id,
            'user_id' => $this->bendahara->id,
            'nomor_pembayaran' => 'PAY-VALID-001',
            'metode_pembayaran' => 'tunai',
            'nominal_bayar' => 25000,
            'waktu_bayar' => now(),
            'status_pembayaran' => 'valid',
        ]);

        Pembayaran::create([
            'tagihan_id' => $tagihanLunas->id,
            'user_id' => $this->bendahara->id,
            'nomor_pembayaran' => 'PAY-BATAL-002',
            'metode_pembayaran' => 'tunai',
            'nominal_bayar' => 77000,
            'waktu_bayar' => now(),
            'status_pembayaran' => 'dibatalkan',
        ]);

        // Index check: only 1 active tagihan (25.000), only 1 valid payment (25.000)
        $resIndex = $this->actingAs($this->bendahara)
            ->get(route('admin.laporan.index', ['bulan' => 9, 'tahun' => 2026]))
            ->assertOk();
        $resIndex->assertSee('PAY-VALID-001');
        $resIndex->assertDontSee('PAY-BATAL-002');
        $resIndex->assertSee('25.000');

        // CSV export works and excludes cancelled
        $resCsv = $this->actingAs($this->bendahara)
            ->get(route('admin.laporan.index', ['bulan' => 9, 'tahun' => 2026, 'export' => 'csv']))
            ->assertOk();
        $csvContent = $resCsv->streamedContent();
        $this->assertStringContainsString('PAY-VALID-001', $csvContent);
        $this->assertStringNotContainsString('PAY-BATAL-002', $csvContent);

        // PDF export returns valid PDF binary
        $resPdf = $this->actingAs($this->bendahara)
            ->get(route('admin.laporan.pdf', ['bulan' => 9, 'tahun' => 2026]))
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resPdf->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $resPdf->getContent());
    }

    public function test_help_center_settings_sync_to_mobile_app_config_and_normalize_whatsapp(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('admin.pengaturan.update'), [
                'siklus_pengambilan_nilai' => 2,
                'siklus_pengambilan_satuan' => 'hari',
                'toleransi_terlambat_hari' => 1,
                'nama_instansi' => 'Dinas PKPLH Kudus Resmi',
                'kontak_wa' => '0812-3456-7890',
                'kontak_email' => 'layanan@kuduskab.go.id',
                'alamat_kantor' => 'Jl. Sunan Muria No. 1 Kudus',
                'jam_operasional' => 'Senin - Jumat 08:00 - 15:30 WIB',
            ])
            ->assertRedirect(route('admin.pengaturan.index'))
            ->assertSessionHas('success');

        $this->getJson('/api/mobile/app-config')
            ->assertOk()
            ->assertJsonPath('data.nama_instansi', 'Dinas PKPLH Kudus Resmi')
            ->assertJsonPath('data.kontak_wa', '6281234567890')
            ->assertJsonPath('data.kontak_email', 'layanan@kuduskab.go.id');

        // Clearing WA & email returns null (no dummy)
        $this->actingAs($this->superAdmin)
            ->post(route('admin.pengaturan.update'), [
                'siklus_pengambilan_nilai' => 2,
                'siklus_pengambilan_satuan' => 'hari',
                'toleransi_terlambat_hari' => 1,
                'kontak_wa' => '',
                'kontak_email' => '',
            ])
            ->assertRedirect(route('admin.pengaturan.index'));

        $this->getJson('/api/mobile/app-config')
            ->assertOk()
            ->assertJsonPath('data.kontak_wa', null)
            ->assertJsonPath('data.kontak_email', null);
    }

    public function test_broadcast_fcm_preview_store_rbac_and_no_live_push_in_tests(): void
    {
        Http::fake();

        $wargaEligible = $this->createUserWithRole('user', 'warga-el@kudus.test');
        DeviceToken::create([
            'user_id' => $wargaEligible->id,
            'token' => 'fcm-token-eligible-12345678901234567890',
            'platform' => 'android',
        ]);

        $wargaOptOut = $this->createUserWithRole('user', 'warga-optout@kudus.test');
        DeviceToken::create([
            'user_id' => $wargaOptOut->id,
            'token' => 'fcm-token-optout-12345678901234567890',
            'platform' => 'android',
        ]);
        NotificationPreference::create([
            'user_id' => $wargaOptOut->id,
            'notif_tagihan' => false,
            'notif_status' => false,
            'notif_pembayaran' => false,
            'notif_pengambilan' => false,
        ]);

        // Preview reflects device_tokens & notification_preferences
        $this->actingAs($this->superAdmin)
            ->getJson(route('admin.broadcast.preview', ['target_tipe' => 'semua_warga']))
            ->assertOk()
            ->assertJsonPath('data.total_users', 2)
            ->assertJsonPath('data.eligible_users', 1)
            ->assertJsonPath('data.blocked_by_preference', 1);

        // Store creates broadcast + audit log without firing real FCM HTTP calls
        $this->actingAs($this->superAdmin)
            ->post(route('admin.broadcast.store'), [
                'judul' => 'Pengumuman Layanan Kebersihan',
                'pesan' => 'Pengambilan sampah berjalan normal sesuai jadwal.',
                'target_tipe' => 'semua_warga',
            ])
            ->assertRedirect(route('admin.broadcast.index'));

        $this->assertDatabaseHas('broadcast_notifications', [
            'judul' => 'Pengumuman Layanan Kebersihan',
            'total_target' => 2,
            'total_perangkat_aktif' => 1,
        ]);
        $this->assertTrue(AuditLog::where('module', 'broadcast_notification')->exists());
        Http::assertNothingSent();

        // Least privilege RBAC
        $this->actingAs($this->pimpinan)->get(route('admin.broadcast.index'))->assertOk();
        $this->actingAs($this->pimpinan)->get(route('admin.broadcast.create'))->assertForbidden();
        $this->actingAs($this->pimpinan)->post(route('admin.broadcast.store'), [
            'judul' => 'Unauthorized',
            'pesan' => 'Blocked',
            'target_tipe' => 'semua_warga',
        ])->assertForbidden();
        $this->actingAs($this->bendahara)->get(route('admin.broadcast.index'))->assertForbidden();
    }

    public function test_obs_006_css_prevents_horizontal_overflow(): void
    {
        $css = file_get_contents(public_path('css/admin-ui.css'));
        $this->assertIsString($css);
        $this->assertStringContainsString('box-sizing: inherit', $css);
        $this->assertStringContainsString('overflow-x: clip', $css);
        $this->assertStringContainsString('flex: 1 1 0%', $css);
        $this->assertStringContainsString('max-inline-size: 100%', $css);
    }
}
