<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\PengajuanWajibRetribusi;
use App\Models\PengambilanSampah;
use App\Models\Setoran;
use App\Models\Tagihan;
use App\Models\WajibRetribusi;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('dashboard.view'), 403);

        $totalPengajuan = PengajuanWajibRetribusi::where('status_pengajuan', 'menunggu')->count();
        $totalWargaAktif = WajibRetribusi::where('status_aktif', true)->count();
        $totalTagihanBelumBayar = Tagihan::where('status', 'belum_bayar')->count();
        $totalPendapatan = (float) Pembayaran::valid()->sum('nominal_bayar');

        // Read-only summary metrics for executive dashboard cards & analytics
        $totalTagihanLunas = Tagihan::where('status', 'lunas')->count();
        $totalNominalTagihan = (float) Tagihan::where('status', '!=', 'dibatalkan')->sum('nominal');
        $totalTagihanAktif = $totalTagihanLunas + $totalTagihanBelumBayar;
        $persenKepatuhan = $totalTagihanAktif > 0
            ? round(($totalTagihanLunas / $totalTagihanAktif) * 100, 1)
            : 0;

        $totalSetoranMenunggu = Setoran::where('status_setoran', 'menunggu')->count();

        $nowWib = Carbon::now('Asia/Jakarta');
        $pengambilanHariIni = PengambilanSampah::whereDate('tanggal_pengambilan', $nowWib->toDateString())->count();
        $pengambilanBulanIni = PengambilanSampah::whereYear('tanggal_pengambilan', $nowWib->year)
            ->whereMonth('tanggal_pengambilan', $nowWib->month)
            ->count();

        // 6-month revenue trend (valid payments only)
        $trenPendapatan = [];
        $maxNominal = 0;
        for ($i = 5; $i >= 0; $i--) {
            $month = $nowWib->copy()->startOfMonth()->subMonths($i);
            $startUtc = $month->copy()->startOfMonth()->timezone('UTC');
            $endUtc = $month->copy()->endOfMonth()->timezone('UTC');

            $nominal = (float) Pembayaran::valid()
                ->whereBetween('waktu_bayar', [$startUtc, $endUtc])
                ->sum('nominal_bayar');

            if ($nominal > $maxNominal) {
                $maxNominal = $nominal;
            }

            $trenPendapatan[] = [
                'label' => $month->copy()->locale('id')->translatedFormat('M'),
                'full_label' => $month->copy()->locale('id')->translatedFormat('F Y'),
                'nominal' => $nominal,
                'persen' => 0,
            ];
        }

        foreach ($trenPendapatan as &$item) {
            $item['persen'] = $maxNominal > 0
                ? max(6, (int) round(($item['nominal'] / $maxNominal) * 100))
                : 6;
        }
        unset($item);

        $pembayaranTerbaru = Pembayaran::valid()
            ->with('tagihan.wajibRetribusi')
            ->latest('waktu_bayar')
            ->limit(5)
            ->get();

        $pengajuanTerbaru = PengajuanWajibRetribusi::with(['jenisRetribusi', 'kecamatan', 'desa'])
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalPengajuan',
            'totalWargaAktif',
            'totalTagihanBelumBayar',
            'totalPendapatan',
            'totalTagihanLunas',
            'totalNominalTagihan',
            'persenKepatuhan',
            'totalSetoranMenunggu',
            'pengambilanHariIni',
            'pengambilanBulanIni',
            'trenPendapatan',
            'pembayaranTerbaru',
            'pengajuanTerbaru'
        ));
    }
}
