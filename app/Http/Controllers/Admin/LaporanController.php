<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\SystemSetting;
use App\Models\Tagihan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public const NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function index(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('laporan.view'), 403);

        $validated = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2099'],
            'export' => ['nullable', 'in:csv,pdf'],
        ]);

        $bulan = (int) ($validated['bulan'] ?? now()->month);
        $tahun = (int) ($validated['tahun'] ?? now()->year);

        if (($validated['export'] ?? null) === 'pdf') {
            return $this->exportPdf($request);
        }

        [$rekap, $pembayaranQuery] = $this->buildLaporanData($bulan, $tahun);

        if (($validated['export'] ?? null) === 'csv') {
            abort_if(! auth()->user()->hasPermission('laporan.export'), 403);

            $rows = $pembayaranQuery->get();
            $filename = "laporan-retribusi-{$tahun}-".str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'.csv';

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Nomor Pembayaran', 'Nomor Tagihan', 'Wajib Retribusi', 'Metode', 'Nominal', 'Petugas', 'Waktu Bayar (WIB)']);
                foreach ($rows as $p) {
                    fputcsv($out, [
                        $p->nomor_pembayaran,
                        $p->tagihan?->nomor_tagihan ?? '-',
                        $p->tagihan?->wajibRetribusi?->nama_lengkap ?? '-',
                        $p->metode_pembayaran,
                        $p->nominal_bayar,
                        $p->petugas?->nama_lengkap ?? '-',
                        $p->waktu_bayar ? $p->waktu_bayar->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') : '-',
                    ]);
                }
                fclose($out);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $pembayarans = $pembayaranQuery->paginate(10)->withQueryString();

        return view('admin.laporan.index', compact(
            'bulan', 'tahun', 'pembayarans', 'rekap'
        ));
    }

    public function exportPdf(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('laporan.export'), 403);

        $validated = $request->validate([
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2099'],
        ]);

        $bulan = (int) ($validated['bulan'] ?? now()->month);
        $tahun = (int) ($validated['tahun'] ?? now()->year);

        [$rekap, $pembayaranQuery] = $this->buildLaporanData($bulan, $tahun);
        $pembayarans = $pembayaranQuery->get();
        $namaBulan = self::NAMA_BULAN;

        $instansi = [
            'nama' => (string) SystemSetting::get('nama_instansi', 'Dinas Perumahan, Kawasan Permukiman dan Lingkungan Hidup Kabupaten Kudus'),
            'alamat' => (string) SystemSetting::get('alamat_kantor', 'Jl. Sunan Muria No. 1, Kabupaten Kudus'),
            'email' => SystemSetting::get('kontak_email'),
            'wa' => SystemSetting::get('kontak_wa'),
        ];

        $pdf = Pdf::loadView('admin.laporan.pdf', compact(
            'bulan',
            'tahun',
            'namaBulan',
            'rekap',
            'pembayarans',
            'instansi',
        ))->setPaper('a4', 'portrait');

        $filename = "laporan-retribusi-{$tahun}-".str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Sumber perhitungan tunggal untuk Web UI, Export CSV, dan Export PDF
     * agar seluruh nominal 100% konsisten dan selalu mengecualikan tagihan/pembayaran dibatalkan.
     *
     * @return array{0: array<string, int|float>, 1: Builder}
     */
    private function buildLaporanData(int $bulan, int $tahun): array
    {
        $tagihans = Tagihan::where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where('status', '!=', 'dibatalkan')
            ->get();

        $pembayaranQuery = Pembayaran::valid()
            ->whereHas('tagihan', function ($query) use ($bulan, $tahun) {
                $query->where('bulan', $bulan)
                    ->where('tahun', $tahun)
                    ->where('status', '!=', 'dibatalkan');
            })
            ->with(['tagihan.wajibRetribusi', 'petugas'])
            ->latest('waktu_bayar');

        $rekap = [
            'total_tagihan' => $tagihans->count(),
            'total_nominal_tagihan' => (float) $tagihans->sum('nominal'),
            'total_tagihan_lunas' => $tagihans->where('status', 'lunas')->count(),
            'total_pembayaran' => (clone $pembayaranQuery)->count(),
            'total_nominal_bayar' => (float) ((clone $pembayaranQuery)->sum('nominal_bayar') ?? 0),
        ];

        return [$rekap, $pembayaranQuery];
    }
}
