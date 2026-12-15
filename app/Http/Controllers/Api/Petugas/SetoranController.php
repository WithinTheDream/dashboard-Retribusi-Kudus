<?php

namespace App\Http\Controllers\Api\Petugas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pembayaran;
use App\Models\Setoran;
use App\Models\SetoranDetail;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SetoranController extends Controller
{
    public function rekap(Request $request)
    {
        $user = $request->user();

        // Ambil seluruh pembayaran tunai milik petugas ini yang belum disetor ke bendahara
        $pembayarans = Pembayaran::with([
            'tagihan.wajibRetribusi.desa',
            'tagihan.wajibRetribusi.kecamatan',
            'tagihan.wajibRetribusi.jenisRetribusi',
        ])
            ->where('user_id', $user->id)
            ->where('metode_pembayaran', 'tunai')
            ->where('is_setor', false)
            ->orderByDesc('waktu_bayar')
            ->get();

        $totalUang = $pembayarans->sum('nominal_bayar');

        $rincian = $pembayarans->map(function ($p) {
            return $this->formatPembayaranItem($p);
        })->values();

        // Riwayat setoran yang sudah disubmit oleh petugas ini
        $riwayat = Setoran::with([
            'bendahara:id,nama_lengkap',
            'details.pembayaran.tagihan.wajibRetribusi.desa',
            'details.pembayaran.tagihan.wajibRetribusi.kecamatan',
        ])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(function ($s) {
                return $this->formatSetoranHistory($s);
            })->values();

        return response()->json([
            'success' => true,
            'data' => [
                'total_uang'       => (int) $totalUang,
                'jumlah_transaksi' => $pembayarans->count(),
                'rincian'          => $rincian,
                'riwayat_setoran'  => $riwayat,
            ]
        ]);
    }

    public function riwayat(Request $request)
    {
        $user = $request->user();

        $riwayat = Setoran::with([
            'bendahara:id,nama_lengkap',
            'details.pembayaran.tagihan.wajibRetribusi.desa',
            'details.pembayaran.tagihan.wajibRetribusi.kecamatan',
        ])
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(function ($s) {
                return $this->formatSetoranHistory($s);
            })->values();

        return response()->json([
            'success' => true,
            'data' => $riwayat,
        ]);
    }

    public function submit(Request $request)
    {
        $user = $request->user();

        try {
            DB::beginTransaction();

            $pembayarans = Pembayaran::where('user_id', $user->id)
                ->where('metode_pembayaran', 'tunai')
                ->where('is_setor', false)
                ->get();

            if ($pembayarans->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada penerimaan tunai yang belum disetor.'
                ], 400);
            }

            $totalUang = $pembayarans->sum('nominal_bayar');

            // Generate nomor setoran unik
            $noSetoran = 'SET-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

            $setoran = Setoran::create([
                'nomor_setoran'   => $noSetoran,
                'user_id'         => $user->id,
                'tanggal_setor'   => now()->toDateString(),
                'total_setoran'   => $totalUang,
                'status_setoran'  => 'menunggu',
            ]);

            foreach ($pembayarans as $p) {
                SetoranDetail::create([
                    'setoran_id'    => $setoran->id,
                    'pembayaran_id' => $p->id,
                ]);

                // Update status pembayaran menjadi sudah disetor
                $p->is_setor = true;
                $p->save();
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Setoran berhasil dikirim ke bendahara.',
                'data' => $setoran
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses setoran.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    private function formatPembayaranItem(Pembayaran $p): array
    {
        $tagihan = $p->tagihan;
        $wr = $tagihan?->wajibRetribusi;

        return [
            'id'                => $p->id,
            'nomor_pembayaran'  => $p->nomor_pembayaran,
            'nominal_bayar'     => (int) $p->nominal_bayar,
            'metode_pembayaran' => $p->metode_pembayaran,
            'waktu_bayar'       => $p->waktu_bayar?->toIso8601String(),
            'waktu_bayar_teks'  => $p->waktu_bayar?->translatedFormat('d M Y, H:i') . ' WIB',
            'is_setor'          => (bool) $p->is_setor,
            'tagihan_id'        => $p->tagihan_id,
            'nomor_tagihan'     => $tagihan?->nomor_tagihan,
            'bulan'             => $tagihan?->bulan,
            'tahun'             => $tagihan?->tahun,
            'warga'             => [
                'id'            => $wr?->id,
                'kode'          => $wr?->kode,
                'nama_lengkap'  => $wr?->nama_lengkap ?? 'Warga',
                'nama_usaha'    => $wr?->nama_usaha,
                'alamat'        => $wr?->alamat,
                'rt'            => $wr?->rt,
                'rw'            => $wr?->rw,
                'no_hp'         => $wr?->no_hp,
                'desa'          => $wr?->desa?->desa,
                'kecamatan'     => $wr?->kecamatan?->kecamatan,
                'jenis'         => $wr?->jenisRetribusi?->nama_jenis,
            ],
        ];
    }

    private function formatSetoranHistory(Setoran $s): array
    {
        $items = $s->details->map(function ($d) {
            return $d->pembayaran ? $this->formatPembayaranItem($d->pembayaran) : null;
        })->filter()->values();

        return [
            'id'               => $s->id,
            'nomor_setoran'    => $s->nomor_setoran,
            'tanggal_setor'    => $s->tanggal_setor,
            'tanggal_teks'     => $s->created_at?->translatedFormat('d M Y, H:i') . ' WIB',
            'total_setoran'    => (int) $s->total_setoran,
            'status_setoran'   => $s->status_setoran,
            'bendahara'        => $s->bendahara?->nama_lengkap,
            'jumlah_transaksi' => $items->count(),
            'rincian'          => $items,
        ];
    }
}
