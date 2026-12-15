<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WajibRetribusi;
use App\Models\PengajuanWajibRetribusi;
use App\Models\Tagihan;
use App\Models\Pembayaran;
use App\Models\Setoran;
use App\Models\PengambilanSampah;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        abort_if(!auth()->user()->hasPermission('dashboard.view'), 403);

        $totalPengajuan = PengajuanWajibRetribusi::where('status_pengajuan', 'menunggu')->count();
        $totalWargaAktif = WajibRetribusi::count();
        $totalTagihanBelumBayar = Tagihan::where('status', 'belum_bayar')->count();
        $totalTagihanLunas = Tagihan::where('status', 'lunas')->count();
        $totalPendapatan = (int) Pembayaran::sum('nominal_bayar');
        $totalNominalTagihan = (int) Tagihan::sum('nominal');
        $totalSetoranMenunggu = Setoran::where('status_setoran', 'menunggu')->count();

        $persenKepatuhan = $totalNominalTagihan > 0
            ? round(($totalPendapatan / $totalNominalTagihan) * 100, 1)
            : 0;

        // Aktivitas pengambilan sampah (hari ini & bulan ini)
        $pengambilanHariIni = PengambilanSampah::whereDate('tanggal_ambil', Carbon::today())->count();
        $pengambilanBulanIni = PengambilanSampah::whereYear('tanggal_ambil', Carbon::now()->year)
            ->whereMonth('tanggal_ambil', Carbon::now()->month)
            ->count();

        // Tren pendapatan 6 bulan terakhir
        $trenPendapatan = [];
        $maxTren = 0;
        for ($i = 5; $i >= 0; $i--) {
            $bulanDate = Carbon::now()->subMonths($i);
            $nominal = (int) Pembayaran::whereYear('waktu_bayar', $bulanDate->year)
                ->whereMonth('waktu_bayar', $bulanDate->month)
                ->sum('nominal_bayar');

            if ($nominal > $maxTren) {
                $maxTren = $nominal;
            }

            $trenPendapatan[] = [
                'label' => $bulanDate->locale('id')->translatedFormat('M'),
                'full_label' => $bulanDate->locale('id')->translatedFormat('F Y'),
                'nominal' => $nominal,
            ];
        }

        foreach ($trenPendapatan as &$item) {
            $item['persen'] = $maxTren > 0 ? max(8, round(($item['nominal'] / $maxTren) * 100)) : 8;
        }
        unset($item);

        // Pembayaran terbaru (5 terakhir)
        $pembayaranTerbaru = Pembayaran::with(['tagihan.wajibRetribusi'])
            ->latest('waktu_bayar')
            ->limit(5)
            ->get();

        // Pengajuan terbaru (5 terakhir)
        $pengajuanTerbaru = PengajuanWajibRetribusi::with(['kecamatan', 'desa', 'jenisRetribusi'])
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalPengajuan',
            'totalWargaAktif',
            'totalTagihanBelumBayar',
            'totalTagihanLunas',
            'totalPendapatan',
            'totalNominalTagihan',
            'totalSetoranMenunggu',
            'persenKepatuhan',
            'pengambilanHariIni',
            'pengambilanBulanIni',
            'trenPendapatan',
            'pembayaranTerbaru',
            'pengajuanTerbaru'
        ));
    }
}
