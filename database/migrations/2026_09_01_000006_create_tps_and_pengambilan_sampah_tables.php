<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tps', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tps', 50)->unique();
            $table->string('qr_code', 64)->unique();
            $table->string('nama_tps');
            $table->text('alamat');
            $table->foreignId('kecamatan_id')->constrained('kecamatans')->restrictOnDelete();
            $table->foreignId('desa_id')->constrained('desas')->restrictOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->string('kapasitas', 100)->nullable();
            $table->string('jadwal_hari', 100)->default('Senin, Rabu, Jumat');
            $table->unsignedSmallInteger('interval_hari')->default(2);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->index(['kecamatan_id', 'desa_id'], 'tps_wilayah_idx');
        });

        Schema::table('wajib_retribusis', function (Blueprint $table) {
            if (! Schema::hasColumn('wajib_retribusis', 'tps_id')) {
                $table->foreignId('tps_id')->nullable()->after('jenis_retribusi_id')->constrained('tps')->nullOnDelete();
            }
        });

        Schema::create('pengambilan_sampahs', function (Blueprint $table) {
            $table->id();
            $table->string('tipe_target', 10); // 'warga' | 'tps'
            $table->string('target_key', 60); // 'warga:{id}' | 'tps:{id}'
            $table->foreignId('wajib_retribusi_id')->nullable()->constrained('wajib_retribusis')->restrictOnDelete();
            $table->foreignId('tps_id')->nullable()->constrained('tps')->restrictOnDelete();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();

            $table->date('tanggal_pengambilan');
            $table->timestamp('waktu_pengambilan');
            $table->string('volume_sampah', 50)->default('normal');
            $table->text('catatan')->nullable();
            $table->string('metode_verifikasi', 30)->default('qr_scan');
            $table->string('foto_bukti')->nullable();
            $table->string('status_pengambilan', 30)->default('selesai');
            $table->timestamps();

            // Cegah pencatatan pengambilan ganda untuk target & tanggal jadwal yang sama
            $table->unique(['target_key', 'tanggal_pengambilan'], 'pengambilan_target_tanggal_unique');
            $table->index(['wajib_retribusi_id', 'tanggal_pengambilan'], 'pengambilan_wr_tanggal_idx');
            $table->index(['tps_id', 'tanggal_pengambilan'], 'pengambilan_tps_tanggal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengambilan_sampahs');

        Schema::table('wajib_retribusis', function (Blueprint $table) {
            if (Schema::hasColumn('wajib_retribusis', 'tps_id')) {
                $table->dropForeign(['tps_id']);
                $table->dropColumn('tps_id');
            }
        });

        Schema::dropIfExists('tps');
    }
};
