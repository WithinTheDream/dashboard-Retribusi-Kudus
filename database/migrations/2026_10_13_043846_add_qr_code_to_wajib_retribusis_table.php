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
            $table->string('qr_code')->nullable()->unique()->after('kode');
        });

        // Isi default qr_code untuk data yang sudah ada
        \DB::table('wajib_retribusis')->whereNull('qr_code')->get()->each(function ($wr) {
            \DB::table('wajib_retribusis')
                ->where('id', $wr->id)
                ->update(['qr_code' => 'QR-' . ($wr->kode ?: 'WR-' . $wr->id)]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wajib_retribusis', function (Blueprint $table) {
            $table->dropColumn('qr_code');
        });
    }
};
