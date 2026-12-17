<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\DokumenPengajuan;
use App\Models\HistoriPengajuan;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\PengajuanWajibRetribusi;
use App\Models\Role;
use App\Models\Tarif;
use App\Models\Tps;
use App\Models\User;
use App\Models\WajibRetribusi;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengajuanAndMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $warga;

    private User $otherWarga;

    private Kecamatan $kecamatan;

    private Desa $desa;

    private JenisRetribusi $jenis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $superRole = Role::where('name', 'super_admin')->firstOrFail();
        $userRole = Role::where('name', 'user')->firstOrFail();

        $this->superAdmin = User::create([
            'nama_lengkap' => 'Super Admin',
            'username' => 'sa_test',
            'email' => 'sa@test.local',
            'no_hp' => '081200000001',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
            'role_id' => $superRole->id,
        ]);

        $this->warga = User::create([
            'nama_lengkap' => 'Warga Satu',
            'username' => 'warga_satu',
            'email' => 'warga1@test.local',
            'no_hp' => '081200000002',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'role_id' => $userRole->id,
        ]);

        $this->otherWarga = User::create([
            'nama_lengkap' => 'Warga Dua',
            'username' => 'warga_dua',
            'email' => 'warga2@test.local',
            'no_hp' => '081200000003',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'role_id' => $userRole->id,
        ]);

        $this->kecamatan = Kecamatan::create(['kecamatan' => 'Bae']);
        $this->desa = Desa::create(['kec_id' => $this->kecamatan->id, 'desa' => 'Dersalam']);
        $this->jenis = JenisRetribusi::create(['kode' => 'RT', 'nama' => 'Rumah Tangga']);
    }

    public function test_wilayah_and_tarif_admin_crud_works_without_field_or_null_crashes(): void
    {
        // Wilayah create
        $this->actingAs($this->superAdmin)
            ->post('/admin/wilayah', ['kecamatan' => 'Jati'])
            ->assertRedirect('/admin/wilayah');
        $this->assertDatabaseHas('kecamatans', ['kecamatan' => 'Jati']);

        // Tarif create with satuan, periode, is_aktif
        $this->actingAs($this->superAdmin)
            ->post('/admin/tarif', [
                'jenis_retribusi_id' => $this->jenis->id,
                'nominal' => 20000,
                'satuan' => 'bulan',
                'periode' => 2026,
                'is_aktif' => 1,
            ])
            ->assertRedirect('/admin/tarif');

        $this->assertDatabaseHas('tarifs', [
            'jenis_retribusi_id' => $this->jenis->id,
            'nominal' => 20000,
            'satuan' => 'bulan',
            'periode' => 2026,
            'is_aktif' => true,
        ]);

        // Undefined show routes must NOT throw 500
        $tarif = Tarif::firstOrFail();
        $this->actingAs($this->superAdmin)->get("/admin/tarif/{$tarif->id}")->assertStatus(405);
    }

    public function test_warga_pengajuan_private_ktp_upload_validation_and_approval_flow(): void
    {
        Storage::fake('local');

        $tps = Tps::create([
            'kode_tps' => 'TPS-BAE-01',
            'nama_tps' => 'TPS Dersalam',
            'alamat' => 'Jl. Dersalam No 1',
            'kecamatan_id' => $this->kecamatan->id,
            'desa_id' => $this->desa->id,
            'latitude' => -6.790000,
            'longitude' => 110.850000,
            'jadwal_hari' => 'Senin, Kamis',
            'interval_hari' => 2,
            'status_aktif' => true,
        ]);

        $token = $this->warga->createToken('mobile', ['user'])->plainTextToken;
        $otherToken = $this->otherWarga->createToken('mobile', ['user'])->plainTextToken;

        // Negative: invalid file extension rejected (422)
        $badFile = UploadedFile::fake()->create('malicious.php', 10, 'application/x-httpd-php');
        $this->withToken($token)->post('/api/mobile/warga/pengajuan', [
            'jenis_retribusi_id' => $this->jenis->id,
            'nik' => '3319010101900001',
            'nama_lengkap' => 'Warga Satu',
            'kecamatan_id' => $this->kecamatan->id,
            'desa_id' => $this->desa->id,
            'alamat' => 'Jl. Muria No. 10',
            'rt' => '1',
            'rw' => '2',
            'no_hp' => '081200000002',
            'latitude' => -6.801234,
            'longitude' => 110.841234,
            'dokumen' => ['KTP' => $badFile],
        ], ['Accept' => 'application/json'])->assertStatus(422);

        // Positive: valid image KTP stored in private 'local' disk, RW normalized to '002'
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $ktpImage = UploadedFile::fake()->createWithContent('ktp.png', $pngBytes);
        $this->app['auth']->forgetGuards();
        $res = $this->withToken($token)->post('/api/mobile/warga/pengajuan', [
            'jenis_retribusi_id' => $this->jenis->id,
            'nik' => '3319010101900001',
            'nama_lengkap' => 'Warga Satu',
            'kecamatan_id' => $this->kecamatan->id,
            'desa_id' => $this->desa->id,
            'alamat' => 'Jl. Muria No. 10',
            'rt' => '1',
            'rw' => '2',
            'no_hp' => '081200000002',
            'latitude' => -6.801234,
            'longitude' => 110.841234,
            'dokumen' => ['KTP' => $ktpImage],
        ], ['Accept' => 'application/json']);

        $res->assertStatus(201);
        $pengajuan = PengajuanWajibRetribusi::firstOrFail();
        $this->assertEquals('001', $pengajuan->rt);
        $this->assertEquals('002', $pengajuan->rw);

        $doc = DokumenPengajuan::where('pengajuan_id', $pengajuan->id)->firstOrFail();
        Storage::disk('local')->assertExists($doc->file_path);

        // Owner can preview their own KTP; other warga gets 403 (anti-IDOR)
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->get("/api/mobile/warga/pengajuan/dokumen/{$doc->id}")->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->get("/api/mobile/warga/pengajuan/dokumen/{$doc->id}")->assertStatus(403);

        // Admin with pengajuan.view can preview KTP
        $this->actingAs($this->superAdmin)->get("/admin/pengajuan/dokumen/{$doc->id}")->assertOk();

        // Admin approves pengajuan -> atomically creates WR with unique opaque qr_code & HistoriPengajuan
        $this->actingAs($this->superAdmin)->put("/admin/pengajuan/{$pengajuan->id}", [
            'nomor_pengajuan' => $pengajuan->nomor_pengajuan,
            'nama_lengkap' => $pengajuan->nama_lengkap,
            'nik' => $pengajuan->nik,
            'jenis_retribusi_id' => $pengajuan->jenis_retribusi_id,
            'kecamatan_id' => $pengajuan->kecamatan_id,
            'desa_id' => $pengajuan->desa_id,
            'alamat' => $pengajuan->alamat,
            'rt' => '001',
            'rw' => '002',
            'latitude' => -6.801234,
            'longitude' => 110.841234,
            'no_hp' => $pengajuan->no_hp,
            'status_pengajuan' => 'disetujui',
            'catatan_admin' => 'Dokumen valid',
        ])->assertRedirect('/admin/pengajuan');

        $wr = WajibRetribusi::where('pengajuan_id', $pengajuan->id)->firstOrFail();
        $this->assertTrue($wr->status_aktif);
        $this->assertNotEmpty($wr->qr_code);
        $this->assertStringNotContainsString($pengajuan->nik, $wr->qr_code);
        $this->assertEquals($tps->id, $wr->tps_id);
        $this->assertGreaterThanOrEqual(2, HistoriPengajuan::where('pengajuan_id', $pengajuan->id)->count());
    }
}
