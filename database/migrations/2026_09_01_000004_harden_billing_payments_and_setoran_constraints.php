<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tagihan: cegah duplikasi per WR + bulan + tahun
        Schema::table('tagihans', function (Blueprint $table) {
            $table->unique(['wajib_retribusi_id', 'bulan', 'tahun'], 'tagihans_wr_bulan_tahun_unique');
            $table->index(['status', 'tahun', 'bulan'], 'tagihans_status_periode_idx');
        });

        // 2. Pembayaran: idempotency key, reversal/pembatalan beraudit, synced_at, dan link Midtrans
        Schema::table('pembayarans', function (Blueprint $table) {
            if (! Schema::hasColumn('pembayarans', 'idempotency_key')) {
                $table->string('idempotency_key', 100)->nullable()->unique()->after('nomor_pembayaran');
            }
            if (! Schema::hasColumn('pembayarans', 'status_pembayaran')) {
                $table->string('status_pembayaran', 20)->default('valid')->after('metode_pembayaran');
            }
            if (! Schema::hasColumn('pembayarans', 'dibatalkan_oleh')) {
                $table->foreignId('dibatalkan_oleh')->nullable()->after('status_pembayaran')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('pembayarans', 'waktu_dibatalkan')) {
                $table->timestamp('waktu_dibatalkan')->nullable()->after('dibatalkan_oleh');
            }
            if (! Schema::hasColumn('pembayarans', 'alasan_batal')) {
                $table->text('alasan_batal')->nullable()->after('waktu_dibatalkan');
            }
            if (! Schema::hasColumn('pembayarans', 'synced_at')) {
                $table->timestamp('synced_at')->nullable()->after('status_sync');
            }
            if (! Schema::hasColumn('pembayarans', 'midtrans_order_id')) {
                $table->string('midtrans_order_id', 100)->nullable()->index()->after('is_setor');
            }
            $table->index(['user_id', 'metode_pembayaran', 'is_setor', 'status_pembayaran'], 'pembayarans_setoran_lookup_idx');
        });

        // 3. Setoran Detail: izinkan riwayat setoran ditolak tetap tersimpan sekaligus cegah pembayaran masuk >1 setoran aktif
        $driver = DB::getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            Schema::table('setoran_details', function (Blueprint $table) {
                $table->dropForeign(['pembayaran_id']);
                $table->dropUnique('setoran_details_pembayaran_id_unique');
                $table->foreign('pembayaran_id')->references('id')->on('pembayarans')->restrictOnDelete();
            });
        } else {
            Schema::table('setoran_details', function (Blueprint $table) {
                $table->dropUnique(['pembayaran_id']);
            });
        }

        Schema::table('setoran_details', function (Blueprint $table) {
            if (! Schema::hasColumn('setoran_details', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('pembayaran_id');
            }
            if (! Schema::hasColumn('setoran_details', 'active_pembayaran_id')) {
                // Bernilai pembayaran_id saat aktif, NULL saat setoran ditolak -> UNIQUE di SQLite & MySQL izinkan multi-NULL
                $table->unsignedBigInteger('active_pembayaran_id')->nullable()->unique()->after('is_active');
            }
            $table->index(['setoran_id', 'pembayaran_id'], 'setoran_details_pair_idx');
        });

        // Backfill active_pembayaran_id untuk baris existing yang setorannya bukan 'ditolak'
        $details = DB::table('setoran_details')
            ->join('setorans', 'setorans.id', '=', 'setoran_details.setoran_id')
            ->select('setoran_details.id', 'setoran_details.pembayaran_id', 'setorans.status_setoran')
            ->get();

        foreach ($details as $detail) {
            $isActive = $detail->status_setoran !== 'ditolak';
            DB::table('setoran_details')->where('id', $detail->id)->update([
                'is_active' => $isActive,
                'active_pembayaran_id' => $isActive ? $detail->pembayaran_id : null,
            ]);
            if (! $isActive) {
                DB::table('pembayarans')->where('id', $detail->pembayaran_id)->update(['is_setor' => false]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('setoran_details', function (Blueprint $table) {
            $table->dropIndex('setoran_details_pair_idx');
            $table->dropUnique(['active_pembayaran_id']);
            $table->dropColumn(['is_active', 'active_pembayaran_id']);
        });

        Schema::table('pembayarans', function (Blueprint $table) {
            $table->dropIndex('pembayarans_setoran_lookup_idx');
            $table->dropForeign(['dibatalkan_oleh']);
            $table->dropColumn([
                'idempotency_key',
                'status_pembayaran',
                'dibatalkan_oleh',
                'waktu_dibatalkan',
                'alasan_batal',
                'synced_at',
                'midtrans_order_id',
            ]);
        });

        Schema::table('tagihans', function (Blueprint $table) {
            $table->dropUnique('tagihans_wr_bulan_tahun_unique');
            $table->dropIndex('tagihans_status_periode_idx');
        });
    }
};
