<?php

namespace Tests\Feature;

use App\Models\Desa;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\PengajuanWajibRetribusi;
use App\Models\User;
use Database\Seeders\BannerSeeder;
use Database\Seeders\DesaSeeder;
use Database\Seeders\JenisRetribusiSeeder;
use Database\Seeders\KecamatanSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleSeeder::class,
            PermissionSeeder::class,
            RolePermissionSeeder::class,
            UserSeeder::class,
            BannerSeeder::class,
            JenisRetribusiSeeder::class,
            KecamatanSeeder::class,
            DesaSeeder::class,
        ]);
    }

    public function test_public_banners_and_app_config_endpoints(): void
    {
        $this->getJson('/api/mobile/banners')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/mobile/app-config')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'nama_instansi',
                    'kontak_wa',
                    'kontak_email',
                    'alamat_kantor',
                    'jam_operasional',
                ],
            ]);
    }

    public function test_login_returns_no_hp_and_profile_can_be_updated(): void
    {
        $login = $this->postJson('/api/mobile/login', [
            'email_or_username' => 'user@retribusikudus.test',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.user.no_hp', '081234567895');

        $token = $login->json('data.token');

        $this->withToken($token)
            ->getJson('/api/mobile/profile')
            ->assertOk()
            ->assertJsonPath('data.no_hp', '081234567895');

        $this->withToken($token)
            ->putJson('/api/mobile/profile', [
                'nama_lengkap' => 'Warga Updated',
                'no_hp' => '089912345678',
            ])
            ->assertOk()
            ->assertJsonPath('data.no_hp', '089912345678');

        $this->assertDatabaseHas('users', [
            'email' => 'user@retribusikudus.test',
            'nama_lengkap' => 'Warga Updated',
            'no_hp' => '089912345678',
        ]);
    }

    public function test_change_password_validates_current_password(): void
    {
        $user = User::where('email', 'user@retribusikudus.test')->firstOrFail();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/mobile/password', [
                'current_password' => 'salah123',
                'new_password' => 'barubanget',
                'new_password_confirmation' => 'barubanget',
            ])
            ->assertStatus(422);

        $this->withToken($token)
            ->putJson('/api/mobile/password', [
                'current_password' => 'password',
                'new_password' => 'barubanget',
                'new_password_confirmation' => 'barubanget',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('barubanget', $user->fresh()->password));
    }

    public function test_fcm_token_deduplicates_across_users_and_clears_on_logout(): void
    {
        $warga = User::where('email', 'user@retribusikudus.test')->firstOrFail();
        $petugas = User::where('email', 'petugas@retribusikudus.test')->firstOrFail();

        $wargaToken = $warga->createToken('test')->plainTextToken;
        $petugasToken = $petugas->createToken('test')->plainTextToken;

        $deviceFcm = 'shared-device-fcm-token-123';

        $this->withToken($wargaToken)
            ->postJson('/api/mobile/fcm-token', ['fcm_token' => $deviceFcm])
            ->assertOk();
        $this->assertSame($deviceFcm, $warga->fresh()->fcm_token);

        // Saat petugas login di perangkat yang sama, token warga harus dilepas
        $this->app['auth']->forgetGuards();
        $this->withToken($petugasToken)
            ->postJson('/api/mobile/fcm-token', ['fcm_token' => $deviceFcm])
            ->assertOk();
        $this->assertNull($warga->fresh()->fcm_token);
        $this->assertSame($deviceFcm, $petugas->fresh()->fcm_token);

        // Logout membersihkan fcm_token
        $this->app['auth']->forgetGuards();
        $this->withToken($petugasToken)
            ->postJson('/api/mobile/logout')
            ->assertOk();
        $this->assertNull($petugas->fresh()->fcm_token);
    }

    public function test_warga_can_submit_and_resubmit_perbaikan_pengajuan_with_npwp_nib(): void
    {
        $warga = User::where('email', 'user@retribusikudus.test')->firstOrFail();
        $token = $warga->createToken('test')->plainTextToken;
        $jenis = JenisRetribusi::firstOrFail();
        $kec = Kecamatan::firstOrFail();
        $desa = Desa::where('kec_id', $kec->id)->firstOrFail();

        $createRes = $this->withToken($token)
            ->postJson('/api/mobile/warga/pengajuan', [
                'jenis_retribusi_id' => $jenis->id,
                'nik' => '3319010101900001',
                'nama_lengkap' => 'Budi Kudus',
                'nama_usaha' => 'Warung Budi',
                'npwp' => '12.345.678.9-012.000',
                'nib' => '9120102938475',
                'kecamatan_id' => $kec->id,
                'desa_id' => $desa->id,
                'alamat' => 'Jl. Sunan Kudus No. 10',
                'rt' => '01',
                'rw' => '02',
                'no_hp' => '081234567895',
                'lat' => -6.804825,
                'lokasi_long' => 110.840660,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.npwp', '12.345.678.9-012.000')
            ->assertJsonPath('data.nib', '9120102938475');

        $pengajuanId = $createRes->json('data.id');

        // Simulasikan admin meminta perbaikan berkas
        PengajuanWajibRetribusi::where('id', $pengajuanId)->update([
            'status_pengajuan' => 'perbaikan',
            'catatan_admin' => 'Mohon perbaiki alamat RT/RW.',
        ]);

        // Warga mengirim ulang perbaikan
        $this->withToken($token)
            ->postJson("/api/mobile/warga/pengajuan/{$pengajuanId}/perbaiki", [
                'jenis_retribusi_id' => $jenis->id,
                'nik' => '3319010101900001',
                'nama_lengkap' => 'Budi Kudus Revisi',
                'nama_usaha' => 'Warung Budi Jaya',
                'npwp' => '12.345.678.9-012.000',
                'nib' => '9120102938475',
                'kecamatan_id' => $kec->id,
                'desa_id' => $desa->id,
                'alamat' => 'Jl. Sunan Kudus No. 10B',
                'rt' => '03',
                'rw' => '04',
                'no_hp' => '081234567895',
                'lat' => -6.804825,
                'lokasi_long' => 110.840660,
            ])
            ->assertOk()
            ->assertJsonPath('data.status_pengajuan', 'menunggu')
            ->assertJsonPath('data.nama_lengkap', 'Budi Kudus Revisi');
    }
}
