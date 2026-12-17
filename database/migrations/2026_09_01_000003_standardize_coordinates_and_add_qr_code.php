<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah latitude & longitude standar pada pengajuan_wajib_retribusis
        Schema::table('pengajuan_wajib_retribusis', function (Blueprint $table) {
            if (! Schema::hasColumn('pengajuan_wajib_retribusis', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('rw');
            }
            if (! Schema::hasColumn('pengajuan_wajib_retribusis', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
        });

        // Migrasi data lama lat/lokasi_long -> latitude/longitude di pengajuan_wajib_retribusis
        if (Schema::hasColumn('pengajuan_wajib_retribusis', 'lat') && Schema::hasColumn('pengajuan_wajib_retribusis', 'lokasi_long')) {
            DB::table('pengajuan_wajib_retribusis')
                ->select('id', 'lat', 'lokasi_long', 'latitude', 'longitude')
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        $lat = $row->latitude ?? (is_numeric($row->lat) ? (float) $row->lat : null);
                        $lng = $row->longitude ?? (is_numeric($row->lokasi_long) ? (float) $row->lokasi_long : null);
                        if ($lat !== null || $lng !== null) {
                            DB::table('pengajuan_wajib_retribusis')->where('id', $row->id)->update([
                                'latitude' => $lat !== null ? max(-90, min(90, $lat)) : null,
                                'longitude' => $lng !== null ? max(-180, min(180, $lng)) : null,
                            ]);
                        }
                    }
                });

            Schema::table('pengajuan_wajib_retribusis', function (Blueprint $table) {
                $table->dropColumn(['lat', 'lokasi_long']);
            });
        }

        // 2. Migrasi data lama lat/lokasi_long -> latitude/longitude di wajib_retribusis & tambah qr_code
        if (Schema::hasColumn('wajib_retribusis', 'lat') && Schema::hasColumn('wajib_retribusis', 'lokasi_long')) {
            DB::table('wajib_retribusis')
                ->select('id', 'lat', 'lokasi_long', 'latitude', 'longitude')
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        $lat = $row->latitude ?? (is_numeric($row->lat) ? (float) $row->lat : null);
                        $lng = $row->longitude ?? (is_numeric($row->lokasi_long) ? (float) $row->lokasi_long : null);
                        if ($lat !== null || $lng !== null) {
                            DB::table('wajib_retribusis')->where('id', $row->id)->update([
                                'latitude' => $lat !== null ? max(-90, min(90, $lat)) : null,
                                'longitude' => $lng !== null ? max(-180, min(180, $lng)) : null,
                            ]);
                        }
                    }
                });

            Schema::table('wajib_retribusis', function (Blueprint $table) {
                $table->dropColumn(['lat', 'lokasi_long']);
            });
        }

        Schema::table('wajib_retribusis', function (Blueprint $table) {
            if (! Schema::hasColumn('wajib_retribusis', 'qr_code')) {
                $table->string('qr_code', 64)->nullable()->unique()->after('kode');
            }
            $table->index(['kecamatan_id', 'desa_id', 'rw'], 'wr_wilayah_idx');
        });

        // Backfill qr_code opaque unik untuk WR yang sudah ada (tidak mengandung NIK)
        DB::table('wajib_retribusis')
            ->whereNull('qr_code')
            ->select('id')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('wajib_retribusis')->where('id', $row->id)->update([
                        'qr_code' => 'WRQR-'.strtoupper(Str::random(12)),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('wajib_retribusis', function (Blueprint $table) {
            $table->dropIndex('wr_wilayah_idx');
            if (Schema::hasColumn('wajib_retribusis', 'qr_code')) {
                $table->dropUnique(['qr_code']);
                $table->dropColumn('qr_code');
            }
            if (! Schema::hasColumn('wajib_retribusis', 'lat')) {
                $table->string('lat')->nullable();
            }
            if (! Schema::hasColumn('wajib_retribusis', 'lokasi_long')) {
                $table->string('lokasi_long')->nullable();
            }
        });

        Schema::table('pengajuan_wajib_retribusis', function (Blueprint $table) {
            if (! Schema::hasColumn('pengajuan_wajib_retribusis', 'lat')) {
                $table->string('lat')->nullable();
            }
            if (! Schema::hasColumn('pengajuan_wajib_retribusis', 'lokasi_long')) {
                $table->string('lokasi_long')->nullable();
            }
            if (Schema::hasColumn('pengajuan_wajib_retribusis', 'latitude')) {
                $table->dropColumn(['latitude', 'longitude']);
            }
        });
    }
};
