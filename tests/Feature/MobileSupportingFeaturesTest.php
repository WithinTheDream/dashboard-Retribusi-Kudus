<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Desa;
use App\Models\DokumenPengajuan;
use App\Models\HistoriPengajuan;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\PengajuanWajibRetribusi;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MobileSupportingFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    private User $otherWarga;

    private User $petugas;

    private Kecamatan $kec;

    private Desa $desa;

    private JenisRetribusi $jenis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);

        $roles = Role::pluck('id', 'name');
        $this->warga = User::create([
            'nama_lengkap' => 'Warga Satu',
            'username' => 'warga_satu',
            'email' => 'warga1@test.local',
            'no_hp' => '081200001111',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'role_id' => $roles['user'],
        ]);

        $this->otherWarga = User::create([
            'nama_lengkap' => 'Warga Dua',
            'username' => 'warga_dua',
            'email' => 'warga2@test.local',
            'no_hp' => '081200002222',
            'password' => Hash::make('Password123!'),
            'role' => 'user',
            'role_id' => $roles['user'],
        ]);

        $this->petugas = User::create([
            'nama_lengkap' => 'Petugas Satu',
            'username' => 'petugas_satu',
            'email' => 'petugas1@test.local',
            'no_hp' => '081200003333',
            'password' => Hash::make('Password123!'),
            'role' => 'petugas',
            'role_id' => $roles['petugas'],
        ]);

        $this->kec = Kecamatan::create(['kecamatan' => 'Bae']);
        $this->desa = Desa::create(['kec_id' => $this->kec->id, 'desa' => 'Dersalam']);
        $this->jenis = JenisRetribusi::create(['kode' => 'RT', 'nama' => 'Rumah Tangga']);
    }

    public function test_edit_profile_whitelists_fields_blocks_escalation_and_logs_audit(): void
    {
        $this->putJson('/api/mobile/profile', ['nama_lengkap' => 'Anon'])->assertStatus(401);

        $wargaToken = $this->warga->createToken('m', ['user'])->plainTextToken;
        $petugasToken = $this->petugas->createToken('m', ['petugas'])->plainTextToken;

        // Duplicate email rejected 422
        $this->withToken($wargaToken)->putJson('/api/mobile/profile', [
            'nama_lengkap' => 'Warga Baru',
            'email' => 'warga2@test.local',
            'no_hp' => '081299998888',
        ])->assertStatus(422);

        // Valid update + attempted privilege escalation fields ('role' & 'role_id') MUST be ignored
        $this->withToken($wargaToken)->putJson('/api/mobile/profile', [
            'nama_lengkap' => 'Warga Satu Revisi',
            'email' => 'warga1.revisi@test.local',
            'no_hp' => '081299998888',
            'role' => 'super_admin',
            'role_id' => 1,
        ])->assertOk()
            ->assertJsonPath('data.nama_lengkap', 'Warga Satu Revisi')
            ->assertJsonPath('data.role', 'user');

        $this->assertEquals('user', $this->warga->fresh()->role);
        $this->assertTrue(AuditLog::where('action', 'update_profile')->where('user_id', $this->warga->id)->exists());

        // Petugas can also update own profile safely
        $this->app['auth']->forgetGuards();
        $this->withToken($petugasToken)->putJson('/api/mobile/profile', [
            'nama_lengkap' => 'Petugas Satu Revisi',
            'email' => 'petugas1.revisi@test.local',
            'no_hp' => '081277776666',
        ])->assertOk()->assertJsonPath('data.role', 'petugas');
    }

    public function test_resubmit_perbaiki_pengajuan_enforces_ownership_status_private_ktp_and_history(): void
    {
        Storage::fake('local');
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        Storage::disk('local')->put('private_dokumen_pengajuan/old_ktp.png', $pngBytes);

        $pengajuan = PengajuanWajibRetribusi::create([
            'nomor_pengajuan' => 'REG-RESUB-01',
            'user_id' => $this->warga->id,
            'jenis_retribusi_id' => $this->jenis->id,
            'nik' => '3319000000001111',
            'nama_lengkap' => 'Warga Satu',
            'kecamatan_id' => $this->kec->id,
            'desa_id' => $this->desa->id,
            'alamat' => 'Jl. Lama',
            'rt' => '001',
            'rw' => '001',
            'latitude' => -6.785,
            'longitude' => 110.858,
            'no_hp' => '081200001111',
            'status_pengajuan' => 'perbaikan',
            'catatan_admin' => 'Mohon perjelas alamat dan foto KTP.',
        ]);

        DokumenPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_dokumen' => 'KTP',
            'file_path' => 'private_dokumen_pengajuan/old_ktp.png',
        ]);

        $wargaToken = $this->warga->createToken('m', ['user'])->plainTextToken;
        $otherToken = $this->otherWarga->createToken('m', ['user'])->plainTextToken;
        $petugasToken = $this->petugas->createToken('m', ['petugas'])->plainTextToken;

        $payload = [
            'jenis_retribusi_id' => $this->jenis->id,
            'nik' => '3319000000001111',
            'nama_lengkap' => 'Warga Satu Perbaikan',
            'kecamatan_id' => $this->kec->id,
            'desa_id' => $this->desa->id,
            'alamat' => 'Jl. Baru Lengkap No. 12',
            'rt' => '2',
            'rw' => '3',
            'no_hp' => '081200001111',
            'latitude' => -6.786,
            'longitude' => 110.859,
        ];

        // Cross-role petugas -> 403
        $this->withToken($petugasToken)
            ->postJson("/api/mobile/warga/pengajuan/{$pengajuan->id}/perbaiki", $payload)
            ->assertStatus(403);

        // Ownership violation (other warga) -> 403
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)
            ->postJson("/api/mobile/warga/pengajuan/{$pengajuan->id}/perbaiki", $payload)
            ->assertStatus(403);

        // Valid resubmit with new KTP file -> 200, status becomes 'menunggu', RW normalized '003', old private KTP replaced
        $this->app['auth']->forgetGuards();
        $newKtp = UploadedFile::fake()->createWithContent('ktp_baru.png', $pngBytes);
        $this->withToken($wargaToken)->post(
            "/api/mobile/warga/pengajuan/{$pengajuan->id}/perbaiki",
            array_merge($payload, ['dokumen' => ['KTP' => $newKtp]]),
            ['Accept' => 'application/json']
        )->assertOk()
            ->assertJsonPath('data.status_pengajuan', 'menunggu')
            ->assertJsonPath('data.rw', '003');

        $fresh = $pengajuan->fresh(['dokumen']);
        $this->assertNull($fresh->catatan_admin);
        $this->assertFalse(Storage::disk('local')->exists('private_dokumen_pengajuan/old_ktp.png'));
        $this->assertTrue(Storage::disk('local')->exists($fresh->dokumen->first()->file_path));
        $this->assertTrue(HistoriPengajuan::where('pengajuan_id', $pengajuan->id)->where('status', 'menunggu')->exists());

        // Attempting resubmit again while status is 'menunggu' -> 422
        $this->withToken($wargaToken)
            ->postJson("/api/mobile/warga/pengajuan/{$pengajuan->id}/perbaiki", $payload)
            ->assertStatus(422);
    }

    public function test_app_config_returns_null_when_unconfigured_and_official_values_when_configured(): void
    {
        $this->getJson('/api/mobile/app-config')
            ->assertOk()
            ->assertJsonPath('data.kontak_wa', null)
            ->assertJsonPath('data.kontak_email', null);

        SystemSetting::set('kontak_wa', '6281122334455', 'string', 'kontak');
        SystemSetting::set('kontak_wa_display', '+62 811-2233-4455', 'string', 'kontak');
        SystemSetting::set('kontak_email', 'layanan@kuduskab.go.id', 'string', 'kontak');
        SystemSetting::set('alamat_kantor', 'Jl. Sunan Muria No. 1 Kudus', 'string', 'kontak');

        $this->getJson('/api/mobile/app-config')
            ->assertOk()
            ->assertJsonPath('data.kontak_wa', '6281122334455')
            ->assertJsonPath('data.kontak_email', 'layanan@kuduskab.go.id')
            ->assertJsonPath('data.alamat_kantor', 'Jl. Sunan Muria No. 1 Kudus');
    }
}
