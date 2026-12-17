<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\PengajuanWajibRetribusi;
use App\Models\Tagihan;
use App\Models\WajibRetribusi;

class DashboardController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('dashboard.view'), 403);

        $totalPengajuan = PengajuanWajibRetribusi::where('status_pengajuan', 'menunggu')->count();
        $totalWargaAktif = WajibRetribusi::where('status_aktif', true)->count();
        $totalTagihanBelumBayar = Tagihan::where('status', 'belum_bayar')->count();
        $totalPendapatan = Pembayaran::valid()->sum('nominal_bayar');

        return view('admin.dashboard', compact(
            'totalPengajuan',
            'totalWargaAktif',
            'totalTagihanBelumBayar',
            'totalPendapatan'
        ));
    }
}
