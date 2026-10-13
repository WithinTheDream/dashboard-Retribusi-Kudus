<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pengambilan_sampahs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tps_id')->constrained('tps')->cascadeOnDelete();
            $table->foreignId('petugas_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('wajib_retribusi_id')->nullable()->constrained('wajib_retribusis')->nullOnDelete();
            $table->date('tanggal_ambil');
            $table->time('jam_ambil')->nullable();
            $table->enum('status', ['terjadwal', 'proses', 'selesai', 'terlewat'])->default('selesai');
            $table->string('volume_sampah')->nullable(); // e.g. "Penuh (100%)", "Sedang (50%)", "1 Kontainer"
            $table->string('foto_bukti')->nullable();
            $table->text('catatan')->nullable();
            $table->enum('metode_verifikasi', ['qr_scan', 'manual', 'gps'])->default('qr_scan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengambilan_sampahs');
    }
};

