<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('laporan.view'), 403);

        $validated = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2099'],
            'export' => ['nullable', 'in:csv'],
        ]);

        $bulan = (int) ($validated['bulan'] ?? now()->month);
        $tahun = (int) ($validated['tahun'] ?? now()->year);

        // Hanya hitung tagihan aktif (exclude 'dibatalkan')
        $tagihans = Tagihan::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where('status', '!=', 'dibatalkan')
            ->get();

        $pembayaranQuery = Pembayaran::valid()
            ->whereHas('tagihan', function ($query) use ($bulan, $tahun) {
                $query->where('bulan', $bulan)
                    ->where('tahun', $tahun);
            })
            ->with(['tagihan.wajibRetribusi', 'petugas'])
            ->latest('waktu_bayar');

        if (($validated['export'] ?? null) === 'csv') {
            abort_if(! auth()->user()->hasPermission('laporan.export'), 403);

            $rows = $pembayaranQuery->get();
            $filename = "laporan-retribusi-{$tahun}-".str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'.csv';

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Nomor Pembayaran', 'Nomor Tagihan', 'Wajib Retribusi', 'Metode', 'Nominal', 'Petugas', 'Waktu Bayar']);
                foreach ($rows as $p) {
                    fputcsv($out, [
                        $p->nomor_pembayaran,
                        $p->tagihan?->nomor_tagihan ?? '-',
                        $p->tagihan?->wajibRetribusi?->nama_lengkap ?? '-',
                        $p->metode_pembayaran,
                        $p->nominal_bayar,
                        $p->petugas?->nama_lengkap ?? '-',
                        $p->waktu_bayar?->format('Y-m-d H:i:s') ?? '-',
                    ]);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $rekap = [
            'total_tagihan' => $tagihans->count(),
            'total_nominal_tagihan' => (float) $tagihans->sum('nominal'),
            'total_tagihan_lunas' => $tagihans->where('status', 'lunas')->count(),
            'total_pembayaran' => (clone $pembayaranQuery)->count(),
            'total_nominal_bayar' => (float) ((clone $pembayaranQuery)->sum('nominal_bayar') ?? 0),
        ];

        $pembayarans = $pembayaranQuery->paginate(10)->withQueryString();

        return view('admin.laporan.index', compact(
            'bulan', 'tahun', 'pembayarans', 'rekap'
        ));
    }
}
