<?php

namespace App\Http\Controllers\Api\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Setoran;
use App\Models\SetoranDetail;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SetoranController extends Controller
{
    public function rekap(Request $request)
    {
        $validated = $request->validate([
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => ['nullable', 'date', 'after_or_equal:tanggal_dari'],
        ]);

        $user = $request->user();

        $query = Pembayaran::with(['tagihan.wajibRetribusi'])
            ->where('user_id', $user->id)
            ->where('metode_pembayaran', 'tunai')
            ->valid()
            ->where('is_setor', false)
            ->orderByDesc('waktu_bayar');

        if (! empty($validated['tanggal_dari'])) {
            $query->whereDate('waktu_bayar', '>=', $validated['tanggal_dari']);
        }
        if (! empty($validated['tanggal_sampai'])) {
            $query->whereDate('waktu_bayar', '<=', $validated['tanggal_sampai']);
        }

        $pembayarans = $query->get();

        $today = Carbon::today();
        $hariSebelumnya = $pembayarans->filter(fn (Pembayaran $p) => $p->waktu_bayar && $p->waktu_bayar->lt($today));

        $riwayatSetoran = Setoran::where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (Setoran $s) => [
                'id' => $s->id,
                'nomor_setoran' => $s->nomor_setoran,
                'tanggal_setor' => $s->tanggal_setor?->toDateString(),
                'total_setoran' => $s->total_setoran,
                'status_setoran' => $s->status_setoran,
                'catatan' => $s->catatan,
                'waktu_verifikasi' => $s->waktu_verifikasi?->toIso8601String(),
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'total_uang' => (float) $pembayarans->sum('nominal_bayar'),
                'jumlah_transaksi' => $pembayarans->count(),
                'transaksi_hari_sebelumnya' => $hariSebelumnya->count(),
                'total_hari_sebelumnya' => (float) $hariSebelumnya->sum('nominal_bayar'),
                'filter' => [
                    'tanggal_dari' => $validated['tanggal_dari'] ?? null,
                    'tanggal_sampai' => $validated['tanggal_sampai'] ?? null,
                ],
                'rincian' => $pembayarans->map(fn (Pembayaran $p) => [
                    'id' => $p->id,
                    'nomor_pembayaran' => $p->nomor_pembayaran,
                    'nominal_bayar' => $p->nominal_bayar,
                    'waktu_bayar' => $p->waktu_bayar?->toIso8601String(),
                    'status_sync' => $p->status_sync,
                    'nomor_tagihan' => $p->tagihan?->nomor_tagihan,
                    'nama_warga' => $p->tagihan?->wajibRetribusi?->nama_lengkap,
                ])->values(),
                'riwayat_setoran' => $riwayatSetoran,
            ],
        ]);
    }

    public function submit(Request $request)
    {
        $validated = $request->validate([
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => ['nullable', 'date', 'after_or_equal:tanggal_dari'],
        ]);

        $user = $request->user();

        try {
            $result = DB::transaction(function () use ($user, $validated) {
                $query = Pembayaran::where('user_id', $user->id)
                    ->where('metode_pembayaran', 'tunai')
                    ->valid()
                    ->where('is_setor', false)
                    ->whereDoesntHave('setoranDetail')
                    ->lockForUpdate();

                if (! empty($validated['tanggal_dari'])) {
                    $query->whereDate('waktu_bayar', '>=', $validated['tanggal_dari']);
                }
                if (! empty($validated['tanggal_sampai'])) {
                    $query->whereDate('waktu_bayar', '<=', $validated['tanggal_sampai']);
                }

                $pembayarans = $query->get();

                if ($pembayarans->isEmpty()) {
                    return ['empty' => true];
                }

                $totalUang = (float) $pembayarans->sum('nominal_bayar');
                $noSetoran = 'SET-'.date('Ymd').'-'.strtoupper(Str::random(6));

                $setoran = Setoran::create([
                    'nomor_setoran' => $noSetoran,
                    'user_id' => $user->id,
                    'tanggal_setor' => now()->toDateString(),
                    'total_setoran' => $totalUang,
                    'status_setoran' => 'menunggu',
                ]);

                foreach ($pembayarans as $p) {
                    SetoranDetail::create([
                        'setoran_id' => $setoran->id,
                        'pembayaran_id' => $p->id,
                        'is_active' => true,
                        'active_pembayaran_id' => $p->id,
                    ]);

                    $p->is_setor = true;
                    $p->save();
                }

                AuditLogService::record('submit', 'setoran', $setoran, null, [
                    'nomor_setoran' => $setoran->nomor_setoran,
                    'total_setoran' => $totalUang,
                    'jumlah_transaksi' => $pembayarans->count(),
                ], $user->id);

                return ['setoran' => $setoran];
            });

            if (! empty($result['empty'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada transaksi tunai yang belum disetorkan.',
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => 'Setoran berhasil dikirim ke bendahara.',
                'data' => $result['setoran'],
            ], 200);
        } catch (\Throwable $e) {
            $payload = [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses setoran.',
            ];
            if (config('app.debug')) {
                $payload['error'] = $e->getMessage();
            }

            return response()->json($payload, 500);
        }
    }
}
