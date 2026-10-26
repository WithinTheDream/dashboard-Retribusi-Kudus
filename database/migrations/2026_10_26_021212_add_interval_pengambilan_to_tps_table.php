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
        Schema::table('tps', function (Blueprint $table) {
            $table->unsignedSmallInteger('interval_pengambilan_hari')->nullable()->after('kapasitas')->comment('Override interval siklus pengambilan sampah khusus TPS ini dalam satuan hari (opsional, null = ikuti global)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tps', function (Blueprint $table) {
            $table->dropColumn('interval_pengambilan_hari');
        });
    }
};
