<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\Desa;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\Pembayaran;
use App\Models\PengajuanWajibRetribusi;
use App\Models\Role;
use App\Models\Setoran;
use App\Models\Tagihan;
use App\Models\Tarif;
use App\Models\Tps;
use App\Models\User;
use App\Models\WajibRetribusi;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUiAndObservationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::where('name', $roleName)->firstOrFail();

        return User::create([
            'nama_lengkap' => 'Test '.ucfirst($roleName),
            'username' => $roleName.'_'.uniqid(),
            'email' => $roleName.'_'.uniqid().'@test.local',
            'no_hp' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => $roleName,
            'role_id' => $role->id,
        ]);
    }

    private function createSamplePengajuanAndWr(Kecamatan $kec, Desa $desa, JenisRetribusi $jenis, string $suffix): array
    {
        $warga = $this->createUserWithRole('user');

        $pengajuan = PengajuanWajibRetribusi::create([
            'user_id' => $warga->id,
            'nomor_pengajuan' => "REG-2026-{$suffix}",
            'nama_lengkap' => "Warga {$suffix}",
            'nik' => '33190101010100'.str_pad($suffix, 2, '0', STR_PAD_LEFT),
            'jenis_retribusi_id' => $jenis->id,
            'kecamatan_id' => $kec->id,
            'desa_id' => $desa->id,
            'alamat' => "Jl. Kudus {$suffix}",
            'rt' => '001',
            'rw' => '002',
            'no_hp' => '081234567891',
            'latitude' => -6.804825,
            'longitude' => 110.840660,
            'status_pengajuan' => 'disetujui',
        ]);

        $wr = WajibRetribusi::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $warga->id,
            'kode' => "WR-{$suffix}",
            'nama_lengkap' => "Warga {$suffix}",
            'nik' => $pengajuan->nik,
            'jenis_retribusi_id' => $jenis->id,
            'kecamatan_id' => $kec->id,
            'desa_id' => $desa->id,
            'alamat' => "Jl. Kudus {$suffix}",
            'rt' => '001',
            'rw' => '002',
            'no_hp' => '081234567891',
            'latitude' => -6.804825,
            'longitude' => 110.840660,
            'status_aktif' => true,
        ]);

        return [$pengajuan, $wr];
    }

    public function test_obs005_login_and_all_admin_pages_render_with_redesigned_ui_without_errors(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');
        $petugas = $this->createUserWithRole('petugas');
        $editableRole = Role::where('name', 'pimpinan')->firstOrFail();

        $kec = Kecamatan::create(['kecamatan' => 'Bae']);
        $desa = Desa::create(['kec_id' => $kec->id, 'desa' => 'Dersalam']);
        $jenis = JenisRetribusi::create(['kode' => 'RT-01', 'nama' => 'Rumah Tangga']);
        $tarif = Tarif::create([
            'jenis_retribusi_id' => $jenis->id,
            'nominal' => 15000,
            'satuan' => 'bulan',
            'periode' => 2026,
            'is_aktif' => true,
        ]);
        $tps = Tps::create([
            'kode_tps' => 'TPS-BAE-01',
            'nama_tps' => 'TPS Dersalam',
            'kecamatan_id' => $kec->id,
            'desa_id' => $desa->id,
            'alamat' => 'Jl. Dersalam',
            'latitude' => -6.804825,
            'longitude' => 110.840660,
            'jadwal_hari' => 'Senin, Kamis',
            'interval_hari' => 3,
            'qr_code' => 'TPS-QR-001',
            'status_aktif' => true,
        ]);

        [$pengajuan, $wr] = $this->createSamplePengajuanAndWr($kec, $desa, $jenis, '01');

        $tagihan = Tagihan::create([
            'wajib_retribusi_id' => $wr->id,
            'nomor_tagihan' => 'INV-202612-000001',
            'bulan' => 12,
            'tahun' => 2026,
            'nominal' => 15000,
            'status' => 'lunas',
        ]);

        $pembayaran = Pembayaran::create([
            'tagihan_id' => $tagihan->id,
            'user_id' => $petugas->id,
            'nomor_pembayaran' => 'BYR-202612-0001',
            'nominal_bayar' => 15000,
            'metode_pembayaran' => 'tunai',
            'status_pembayaran' => 'valid',
            'waktu_bayar' => now(),
        ]);

        $setoran = Setoran::create([
            'user_id' => $petugas->id,
            'nomor_setoran' => 'STR-202612-0001',
            'tanggal_setor' => now()->toDateString(),
            'total_setoran' => 15000,
            'status_setoran' => 'menunggu',
        ]);

        $banner = Banner::create([
            'judul' => 'Pengumuman Layanan',
            'deskripsi' => 'Jadwal rutin pengangkutan',
            'gambar' => 'banners/sample.jpg',
            'urutan' => 1,
            'is_active' => true,
        ]);

        // Login page uses redesigned Civic Emerald UI
        $this->get('/login')
            ->assertOk()
            ->assertSee('css/admin-ui.css', false)
            ->assertSee('auth-shell', false);

        // All main admin GET routes (index, create, edit, show) render cleanly with redesigned shell
        $routes = [
            '/admin/dashboard',
            '/admin/wilayah',
            '/admin/wilayah/create',
            "/admin/wilayah/{$kec->id}/edit",
            '/admin/jenis-retribusi',
            '/admin/jenis-retribusi/create',
            "/admin/jenis-retribusi/{$jenis->id}/edit",
            '/admin/tarif',
            '/admin/tarif/create',
            "/admin/tarif/{$tarif->id}/edit",
            '/admin/tps',
            '/admin/tps/create',
            "/admin/tps/{$tps->id}/edit",
            '/admin/wajib-retribusi',
            '/admin/wajib-retribusi/create',
            "/admin/wajib-retribusi/{$wr->id}",
            "/admin/wajib-retribusi/{$wr->id}/edit",
            '/admin/pengajuan',
            '/admin/pengajuan/create',
            "/admin/pengajuan/{$pengajuan->id}/edit",
            '/admin/tagihan',
            '/admin/tagihan/create',
            "/admin/tagihan/{$tagihan->id}/edit",
            '/admin/pembayaran',
            '/admin/pembayaran/create',
            "/admin/pembayaran/{$pembayaran->id}/edit",
            '/admin/setoran',
            "/admin/setoran/{$setoran->id}",
            '/admin/petugas',
            '/admin/petugas/create',
            "/admin/petugas/{$petugas->id}/edit",
            '/admin/pengambilan',
            '/admin/laporan',
            '/admin/audit-logs',
            '/admin/pengguna',
            '/admin/pengguna/create',
            "/admin/pengguna/{$petugas->id}/edit",
            '/admin/roles',
            '/admin/roles/create',
            "/admin/roles/{$editableRole->id}/edit",
            '/admin/banners',
            '/admin/banners/create',
            "/admin/banners/{$banner->id}/edit",
        ];

        foreach ($routes as $uri) {
            $this->actingAs($superAdmin)
                ->get($uri)
                ->assertOk()
                ->assertSee('css/admin-ui.css', false)
                ->assertSee('app-shell', false);
        }
    }

    public function test_obs001_bendahara_audit_log_permission_matches_seeded_rbac(): void
    {
        $bendahara = $this->createUserWithRole('bendahara');

        $this->assertTrue($bendahara->hasPermission('audit.view'));
        $this->actingAs($bendahara)
            ->get('/admin/audit-logs')
            ->assertOk()
            ->assertSee('Riwayat Audit Aktivitas Sensitif');
    }

    public function test_obs002_pimpinan_has_strictly_read_only_ui_and_backend_blocks_mutations(): void
    {
        $pimpinan = $this->createUserWithRole('pimpinan');

        $kec = Kecamatan::create(['kecamatan' => 'Kota Kudus']);
        $desa = Desa::create(['kec_id' => $kec->id, 'desa' => 'Barongan']);
        $jenis = JenisRetribusi::create(['kode' => 'RT-02', 'nama' => 'Rumah Tangga B']);
        [, $wr] = $this->createSamplePengajuanAndWr($kec, $desa, $jenis, '02');

        // Read-only index views should succeed and hide mutation buttons
        $this->actingAs($pimpinan)
            ->get('/admin/wilayah')
            ->assertOk()
            ->assertDontSee('+ Tambah Kecamatan')
            ->assertDontSee("admin/wilayah/{$kec->id}/edit");

        $this->actingAs($pimpinan)
            ->get('/admin/wajib-retribusi')
            ->assertOk()
            ->assertDontSee('+ Tambah Wajib Retribusi')
            ->assertDontSee("admin/wajib-retribusi/{$wr->id}/edit");

        // Detail page must NOT show Edit Data button to Pimpinan
        $this->actingAs($pimpinan)
            ->get("/admin/wajib-retribusi/{$wr->id}")
            ->assertOk()
            ->assertDontSee('Edit Data');

        $this->actingAs($pimpinan)
            ->get('/admin/tagihan')
            ->assertOk()
            ->assertDontSee('Generate Tagihan Bulanan')
            ->assertDontSee('+ Tambah Tagihan');

        $this->actingAs($pimpinan)
            ->get('/admin/pembayaran')
            ->assertOk()
            ->assertDontSee('+ Tambah Pembayaran');

        // Backend must block unauthorized mutation attempts with 403
        $this->actingAs($pimpinan)->post('/admin/wilayah', ['kecamatan' => 'Ilegal'])->assertStatus(403);
        $this->actingAs($pimpinan)->put("/admin/wilayah/{$kec->id}", ['kecamatan' => 'Ubah'])->assertStatus(403);
        $this->actingAs($pimpinan)->delete("/admin/wilayah/{$kec->id}")->assertStatus(403);
        $this->actingAs($pimpinan)->post('/admin/tagihan/generate')->assertStatus(403);
        $this->actingAs($pimpinan)->get("/admin/wajib-retribusi/{$wr->id}/edit")->assertStatus(403);
    }

    public function test_obs003_audit_log_displays_asia_jakarta_wib_while_preserving_utc_storage(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');

        $utcTime = Carbon::create(2026, 12, 17, 3, 30, 15, 'UTC');
        $log = new AuditLog([
            'user_id' => $superAdmin->id,
            'action' => 'web_login',
            'module' => 'auth',
            'ip_address' => '127.0.0.1',
            'new_values' => ['role' => 'super_admin'],
        ]);
        $log->created_at = $utcTime;
        $log->updated_at = $utcTime;
        $log->save();

        // Storage stays UTC (consistent)
        $this->assertEquals('2026-12-17 03:30:15', $log->fresh()->getRawOriginal('created_at'));

        // Display renders Asia/Jakarta (+7 hours -> 10:30:15 WIB)
        $this->actingAs($superAdmin)
            ->get('/admin/audit-logs')
            ->assertOk()
            ->assertSee('17/12/2026 10:30:15 WIB');
    }

    public function test_obs004_rejected_wilayah_deletion_preserves_data_and_renders_error_feedback(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');

        $bae = Kecamatan::create(['kecamatan' => 'Bae']);
        Desa::create(['kec_id' => $bae->id, 'desa' => 'Dersalam']);

        $response = $this->actingAs($superAdmin)
            ->from('/admin/wilayah')
            ->followingRedirects()
            ->delete("/admin/wilayah/{$bae->id}");

        // Kecamatan must still exist (FK / child protection preserved)
        $this->assertDatabaseHas('kecamatans', ['id' => $bae->id, 'kecamatan' => 'Bae']);

        // Informative error message must be rendered in the redirected page
        $response->assertOk()
            ->assertSee('Kecamatan tidak dapat dihapus karena masih memiliki data desa terkait.');
    }
}
