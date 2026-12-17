<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            Schema::table('penugasan_wilayahs', function (Blueprint $table) {
                $table->dropForeign(['desa_id']);
            });

            Schema::table('penugasan_wilayahs', function (Blueprint $table) {
                $table->unsignedBigInteger('desa_id')->nullable()->change();
                $table->foreign('desa_id')->references('id')->on('desas')->restrictOnDelete();
            });
        } else {
            Schema::table('penugasan_wilayahs', function (Blueprint $table) {
                $table->unsignedBigInteger('desa_id')->nullable()->change();
            });
        }

        if (! Schema::hasColumn('penugasan_wilayahs', 'tipe_penugasan')) {
            Schema::table('penugasan_wilayahs', function (Blueprint $table) {
                $table->string('tipe_penugasan', 20)->default('keduanya')->after('rw');
                $table->index(['user_id', 'tipe_penugasan'], 'penugasan_user_tipe_idx');
            });
        }

        // Normalisasi data RW existing menjadi 3 digit ('001')
        $normalizeRw = static function (?string $rw): ?string {
            if ($rw === null) {
                return null;
            }
            $digits = preg_replace('/\D/', '', trim($rw));
            if ($digits === '' || $digits === null) {
                return null;
            }

            return str_pad(ltrim($digits, '0') ?: '0', 3, '0', STR_PAD_LEFT);
        };

        foreach (['penugasan_wilayahs', 'pengajuan_wajib_retribusis', 'wajib_retribusis'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'rw')) {
                DB::table($tableName)
                    ->whereNotNull('rw')
                    ->select('id', 'rw')
                    ->orderBy('id')
                    ->chunkById(200, function ($rows) use ($tableName, $normalizeRw) {
                        foreach ($rows as $row) {
                            $normalized = $normalizeRw($row->rw);
                            if ($normalized !== null && $normalized !== $row->rw) {
                                DB::table($tableName)->where('id', $row->id)->update(['rw' => $normalized]);
                            }
                        }
                    });
            }
        }

        // Backfill users.role_id berdasarkan roles.name (termasuk legacy 'admin' -> 'super_admin')
        if (Schema::hasTable('roles') && Schema::hasTable('users')) {
            $rolesMap = DB::table('roles')->pluck('id', 'name')->all();
            if (! empty($rolesMap)) {
                DB::table('users')
                    ->whereNull('role_id')
                    ->select('id', 'role')
                    ->orderBy('id')
                    ->chunkById(200, function ($users) use ($rolesMap) {
                        foreach ($users as $user) {
                            $roleName = $user->role === 'admin' ? 'super_admin' : ($user->role ?: 'user');
                            if (isset($rolesMap[$roleName])) {
                                DB::table('users')->where('id', $user->id)->update([
                                    'role_id' => $rolesMap[$roleName],
                                    'role' => $roleName,
                                ]);
                            }
                        }
                    });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('penugasan_wilayahs', 'tipe_penugasan')) {
            Schema::table('penugasan_wilayahs', function (Blueprint $table) {
                $table->dropIndex('penugasan_user_tipe_idx');
                $table->dropColumn('tipe_penugasan');
            });
        }
    }
};
