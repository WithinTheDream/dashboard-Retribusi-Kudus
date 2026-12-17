<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('broadcast_notifications')) {
            return;
        }

        Schema::create('broadcast_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->text('pesan');
            $table->string('target_tipe', 40)->default('semua_warga');
            $table->string('target_nilai')->nullable();
            $table->unsignedInteger('total_target')->default(0);
            $table->unsignedInteger('total_perangkat_aktif')->default(0);
            $table->unsignedInteger('total_terkirim')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcast_notifications');
    }
};
