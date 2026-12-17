<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PermissionSeeder::class, RolePermissionSeeder::class]);
    }

    private function createUserWithRole(string $roleName, array $overrides = []): User
    {
        $role = Role::where('name', $roleName)->firstOrFail();

        return User::create(array_merge([
            'nama_lengkap' => 'Test '.ucfirst($roleName),
            'username' => $roleName.'_'.uniqid(),
            'email' => $roleName.'_'.uniqid().'@test.local',
            'no_hp' => '081234567890',
            'password' => Hash::make('password123'),
            'role' => $roleName,
            'role_id' => $role->id,
        ], $overrides));
    }

    public function test_warga_registration_requires_no_hp_and_syncs_role_id(): void
    {
        // Negative: missing no_hp must fail 422
        $fail = $this->postJson('/api/mobile/register', [
            'nama_lengkap' => 'Budi Warga',
            'username' => 'budi_warga',
            'email' => 'budi@test.local',
            'password' => 'secret123',
        ]);
        $fail->assertStatus(422)->assertJsonValidationErrors(['no_hp']);

        // Positive: valid registration returns 201 and sets role_id
        $ok = $this->postJson('/api/mobile/register', [
            'nama_lengkap' => 'Budi Warga',
            'username' => 'budi_warga',
            'email' => 'budi@test.local',
            'password' => 'secret123',
            'no_hp' => '081234567890',
        ]);
        $ok->assertStatus(201)->assertJsonPath('success', true);

        $user = User::where('username', 'budi_warga')->firstOrFail();
        $userRole = Role::where('name', 'user')->firstOrFail();
        $this->assertEquals($userRole->id, $user->role_id);
        $this->assertEquals('user', $user->role);
    }

    public function test_mobile_login_restricts_admin_accounts_and_enforces_cross_role_access(): void
    {
        $admin = $this->createUserWithRole('admin_dinas', ['username' => 'admindinas1']);
        $warga = $this->createUserWithRole('user', ['username' => 'warga1']);
        $petugas = $this->createUserWithRole('petugas', ['username' => 'petugas1']);

        // Admin cannot login to mobile API
        $this->postJson('/api/mobile/login', [
            'email_or_username' => $admin->username,
            'password' => 'password123',
        ])->assertStatus(403);

        // Warga login succeeds
        $wargaLogin = $this->postJson('/api/mobile/login', [
            'email_or_username' => $warga->username,
            'password' => 'password123',
        ])->assertOk();
        $wargaToken = $wargaLogin->json('data.token');

        // Petugas login succeeds
        $petugasLogin = $this->postJson('/api/mobile/login', [
            'email_or_username' => $petugas->username,
            'password' => 'password123',
        ])->assertOk();
        $petugasToken = $petugasLogin->json('data.token');

        // Cross-role negative tests: Warga cannot call ANY petugas endpoints
        foreach (['/api/mobile/petugas/tagihan', '/api/mobile/petugas/setoran/rekap', '/api/mobile/petugas/tps', '/api/mobile/petugas/rute-warga'] as $uri) {
            $this->app['auth']->forgetGuards();
            $this->withToken($wargaToken)->getJson($uri)->assertStatus(403);
        }
        $this->app['auth']->forgetGuards();
        $this->withToken($wargaToken)->postJson('/api/mobile/petugas/pembayaran/tunai', ['tagihan_id' => 1])->assertStatus(403);
        $this->app['auth']->forgetGuards();
        $this->withToken($wargaToken)->postJson('/api/mobile/petugas/setoran/submit')->assertStatus(403);
        $this->app['auth']->forgetGuards();
        $this->withToken($wargaToken)->postJson('/api/mobile/petugas/scan-qr', ['qr_code' => 'ABC'])->assertStatus(403);

        // Cross-role negative tests: Petugas cannot call warga endpoints
        $this->app['auth']->forgetGuards();
        $this->withToken($petugasToken)->getJson('/api/mobile/warga/dashboard')->assertStatus(403);
        $this->app['auth']->forgetGuards();
        $this->withToken($petugasToken)->getJson('/api/mobile/warga/pengajuan/status')->assertStatus(403);
    }

    public function test_expired_sanctum_token_is_rejected_with_401(): void
    {
        $warga = $this->createUserWithRole('user');
        $newToken = $warga->createToken('expired-device', ['user'], now()->subMinutes(5));

        $this->withToken($newToken->plainTextToken)
            ->getJson('/api/mobile/profile')
            ->assertStatus(401);
    }

    public function test_change_password_validates_old_password_and_revokes_previous_tokens(): void
    {
        $warga = $this->createUserWithRole('user');
        $oldToken = $warga->createToken('old-session', ['user'], now()->addHour())->plainTextToken;

        // Wrong current password
        $this->withToken($oldToken)->postJson('/api/mobile/change-password', [
            'current_password' => 'wrong_pwd',
            'new_password' => 'newpassword123',
            'new_password_confirmation' => 'newpassword123',
        ])->assertStatus(422);

        // Valid change password
        $res = $this->withToken($oldToken)->postJson('/api/mobile/change-password', [
            'current_password' => 'password123',
            'new_password' => 'newpassword123',
            'new_password_confirmation' => 'newpassword123',
        ])->assertOk();

        $freshToken = $res->json('data.token');
        $this->assertNotEmpty($freshToken);

        // Old token must be revoked (1 token remaining: the fresh one)
        $this->assertEquals(1, $warga->tokens()->count());
        $this->assertTrue(Hash::check('newpassword123', $warga->fresh()->password));
        $this->assertTrue(AuditLog::where('action', 'change_password')->where('user_id', $warga->id)->exists());
    }

    public function test_web_admin_access_for_all_authorized_roles_and_least_privilege(): void
    {
        $superAdmin = $this->createUserWithRole('super_admin');
        $adminDinas = $this->createUserWithRole('admin_dinas');
        $bendahara = $this->createUserWithRole('bendahara');
        $pimpinan = $this->createUserWithRole('pimpinan');
        $warga = $this->createUserWithRole('user');
        $petugas = $this->createUserWithRole('petugas');

        // Custom role with dashboard.view
        $customRole = Role::create([
            'name' => 'auditor_custom',
            'display_name' => 'Auditor Custom',
            'is_system' => false,
        ]);
        $customRole->permissions()->sync(
            Permission::whereIn('name', ['dashboard.view', 'audit.view'])->pluck('id')
        );
        $auditor = $this->createUserWithRole('auditor_custom');

        // All authorized roles can reach /admin/dashboard
        foreach ([$superAdmin, $adminDinas, $bendahara, $pimpinan, $auditor] as $actor) {
            $this->actingAs($actor)->get('/admin/dashboard')->assertOk();
        }

        // Mobile roles are blocked from /admin/dashboard (403)
        $this->actingAs($warga)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($petugas)->get('/admin/dashboard')->assertStatus(403);

        // Least privilege checks
        $this->actingAs($bendahara)->get('/admin/setoran')->assertOk();
        $this->actingAs($bendahara)->get('/admin/pengguna')->assertStatus(403);
        $this->actingAs($pimpinan)->get('/admin/laporan')->assertOk();
        $this->actingAs($pimpinan)->get('/admin/tarif/create')->assertStatus(403);
        $this->actingAs($auditor)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($auditor)->get('/admin/setoran')->assertStatus(403);

        // Admin Dinas cannot edit or delete Super Admin
        $this->actingAs($adminDinas)->get("/admin/pengguna/{$superAdmin->id}/edit")->assertStatus(403);
        $this->actingAs($adminDinas)->delete("/admin/pengguna/{$superAdmin->id}")->assertStatus(403);

        // PetugasController cannot edit/delete a non-petugas account (404)
        $this->actingAs($superAdmin)->get("/admin/petugas/{$warga->id}/edit")->assertStatus(404);
        $this->actingAs($superAdmin)->delete("/admin/petugas/{$adminDinas->id}")->assertStatus(404);
    }

    public function test_web_login_rejects_mobile_user_without_route_home_crash(): void
    {
        $warga = $this->createUserWithRole('user', ['username' => 'warga_web_test']);

        $res = $this->withSession(['captcha_code' => 'abcde'])
            ->post('/login', [
                'username' => $warga->email, // also verifies email login works
                'password' => 'password123',
                'captcha' => 'ABCDE',
            ]);

        $res->assertRedirect();
        $res->assertSessionHasErrors('username');
        $this->assertGuest();
    }
}
