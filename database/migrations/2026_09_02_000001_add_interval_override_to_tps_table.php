<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tps', function (Blueprint $table) {
            if (! Schema::hasColumn('tps', 'interval_override_hari')) {
                $table->unsignedSmallInteger('interval_override_hari')
                    ->nullable()
                    ->after('interval_hari');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tps', function (Blueprint $table) {
            if (Schema::hasColumn('tps', 'interval_override_hari')) {
                $table->dropColumn('interval_override_hari');
            }
        });
    }
};
