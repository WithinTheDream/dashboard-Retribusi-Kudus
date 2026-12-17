<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $allPermissions = Permission::pluck('id')->all();

        Role::where('name', 'super_admin')
            ->first()
            ?->permissions()
            ->sync($allPermissions);

        // Admin Dinas: operasional harian, tanpa delete user & tanpa edit roles
        $this->syncRole('admin_dinas', [
            'dashboard.view',
            'users.view',
            'users.create',
            'users.update',
            'wilayah.view',
            'wilayah.create',
            'wilayah.update',
            'wilayah.delete',
            'jenis_retribusi.view',
            'jenis_retribusi.create',
            'jenis_retribusi.update',
            'jenis_retribusi.delete',
            'tarif.view',
            'tarif.create',
            'tarif.update',
            'tarif.delete',
            'wajib_retribusi.view',
            'wajib_retribusi.create',
            'wajib_retribusi.update',
            'wajib_retribusi.delete',
            'pengajuan.view',
            'pengajuan.create',
            'pengajuan.update',
            'pengajuan.verify',
            'pengajuan.delete',
            'tagihan.view',
            'tagihan.create',
            'tagihan.update',
            'tagihan.delete',
            'pembayaran.view',
            'pembayaran.create',
            'setoran.view',
            'petugas.view',
            'petugas.create',
            'petugas.update',
            'petugas.delete',
            'tps.view',
            'tps.create',
            'tps.update',
            'tps.delete',
            'pengambilan.view',
            'pengambilan.update',
            'pengaturan.view',
            'pengaturan.update',
            'broadcast.view',
            'broadcast.create',
            'banner.view',
            'banner.create',
            'banner.update',
            'banner.delete',
            'laporan.view',
            'laporan.export',
            'audit.view',
        ]);

        // Bendahara: fokus keuangan, pembayaran, verifikasi setoran, dan laporan
        $this->syncRole('bendahara', [
            'dashboard.view',
            'tagihan.view',
            'pembayaran.view',
            'pembayaran.create',
            'pembayaran.verify',
            'pembayaran.cancel',
            'setoran.view',
            'setoran.update',
            'laporan.view',
            'laporan.export',
            'audit.view',
        ]);

        // Pimpinan: read-only monitoring & laporan
        $this->syncRole('pimpinan', [
            'dashboard.view',
            'wilayah.view',
            'jenis_retribusi.view',
            'tarif.view',
            'wajib_retribusi.view',
            'pengajuan.view',
            'tagihan.view',
            'pembayaran.view',
            'setoran.view',
            'petugas.view',
            'tps.view',
            'pengambilan.view',
            'pengaturan.view',
            'broadcast.view',
            'laporan.view',
            'laporan.export',
            'audit.view',
        ]);

        // Petugas & User adalah role aplikasi mobile (least privilege: tanpa akses web admin)
        $this->syncRole('petugas', []);
        $this->syncRole('user', []);
    }

    private function syncRole(string $roleName, array $permissions): void
    {
        $role = Role::where('name', $roleName)->first();

        if (! $role) {
            return;
        }

        $permissionIds = Permission::whereIn('name', $permissions)->pluck('id');
        $role->permissions()->sync($permissionIds);
    }
}
