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
        Schema::table('wajib_retribusis', function (Blueprint $table) {
            $table->foreignId('tps_id')->nullable()->after('desa_id')->constrained('tps')->nullOnDelete();
        });

        Schema::table('pengajuan_wajib_retribusis', function (Blueprint $table) {
            $table->foreignId('tps_id')->nullable()->after('desa_id')->constrained('tps')->nullOnDelete();
        });

        Schema::table('penugasan_wilayahs', function (Blueprint $table) {
            $table->foreignId('tps_id')->nullable()->after('desa_id')->constrained('tps')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('penugasan_wilayahs', function (Blueprint $table) {
            $table->dropForeign(['tps_id']);
            $table->dropColumn('tps_id');
        });

        Schema::table('pengajuan_wajib_retribusis', function (Blueprint $table) {
            $table->dropForeign(['tps_id']);
            $table->dropColumn('tps_id');
        });

        Schema::table('wajib_retribusis', function (Blueprint $table) {
            $table->dropForeign(['tps_id']);
            $table->dropColumn('tps_id');
        });
    }
};

