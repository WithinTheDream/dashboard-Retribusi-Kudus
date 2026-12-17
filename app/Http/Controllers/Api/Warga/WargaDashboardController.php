<?php

namespace App\Http\Controllers\Api\Warga;

use App\Http\Controllers\Controller;
use App\Models\PengambilanSampah;
use App\Models\Tagihan;
use App\Models\WajibRetribusi;
use App\Services\PengambilanService;
use Illuminate\Http\Request;

class WargaDashboardController extends Controller
{
    public function __construct(private readonly PengambilanService $pengambilanService) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $wajibRetribusi = WajibRetribusi::with(['kecamatan', 'desa', 'jenisRetribusi', 'tps.kecamatan', 'tps.desa', 'user'])
            ->where('user_id', $user->id)
            ->orderByDesc('status_aktif')
            ->latest('id')
            ->first();

        if (! $wajibRetribusi) {
            return response()->json([
                'success' => true,
                'data' => [
                    'profil' => null,
                    'warga_qr_code' => null,
                    'sisa_tagihan' => [],
                    'total_sisa_tagihan' => 0,
                    'riwayat_pembayaran' => [],
                    'info_tps' => null,
                    'status_pengambilan' => null,
                    'rumah_diambil_hari_ini' => false,
                    'pengambilan_rumah_hari_ini' => null,
                    'riwayat_pengambilan' => [],
                ],
            ]);
        }

        $sisaTagihan = Tagihan::where('wajib_retribusi_id', $wajibRetribusi->id)
            ->where('status', 'belum_bayar')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        $riwayatPembayaran = Tagihan::with(['pembayaran'])
            ->where('wajib_retribusi_id', $wajibRetribusi->id)
            ->where('status', 'lunas')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        $statusPengambilan = $this->pengambilanService->buildStatusForWajibRetribusi($wajibRetribusi);

        $pickupHariIni = PengambilanSampah::with('petugas')
            ->where('tipe_target', 'warga')
            ->where('wajib_retribusi_id', $wajibRetribusi->id)
            ->whereDate('tanggal_pengambilan', now()->toDateString())
            ->first();

        $riwayatPengambilan = PengambilanSampah::with('petugas')
            ->where('tipe_target', 'warga')
            ->where('wajib_retribusi_id', $wajibRetribusi->id)
            ->latest('waktu_pengambilan')
            ->limit(10)
            ->get()
            ->map(fn (PengambilanSampah $p) => $this->pengambilanService->formatPickupRecord($p))
            ->values();

        $infoTps = null;
        if ($wajibRetribusi->tps) {
            $tps = $wajibRetribusi->tps;
            $tpsStatus = $this->pengambilanService->buildStatusForTps($tps);
            $infoTps = [
                'id' => $tps->id,
                'kode_tps' => $tps->kode_tps,
                'qr_code' => $tps->qr_code,
                'nama_tps' => $tps->nama_tps,
                'alamat' => $tps->alamat,
                'kecamatan' => $tps->kecamatan?->kecamatan,
                'desa' => $tps->desa?->desa,
                'latitude' => $tps->latitude,
                'longitude' => $tps->longitude,
                'kapasitas' => $tps->kapasitas,
                'jadwal_hari' => $tps->jadwal_hari,
                'interval_hari' => $tps->interval_hari,
                'status_pengambilan' => $tpsStatus,
            ];
        }

        $profil = [
            'id' => $wajibRetribusi->id,
            'kode' => $wajibRetribusi->kode,
            'kode_wajib_retribusi' => $wajibRetribusi->kode,
            'qr_code' => $wajibRetribusi->qr_code,
            'nama_lengkap' => $wajibRetribusi->nama_lengkap,
            'nama_usaha' => $wajibRetribusi->nama_usaha,
            'alamat' => $wajibRetribusi->alamat,
            'rt' => $wajibRetribusi->rt,
            'rw' => $wajibRetribusi->rw,
            'no_hp' => $wajibRetribusi->no_hp,
            'latitude' => $wajibRetribusi->latitude,
            'longitude' => $wajibRetribusi->longitude,
            'status_aktif' => (bool) $wajibRetribusi->status_aktif,
            'email' => $user->email,
            'user' => [
                'id' => $user->id,
                'nama_lengkap' => $user->nama_lengkap,
                'email' => $user->email,
                'no_hp' => $user->no_hp,
            ],
            'kecamatan' => $wajibRetribusi->kecamatan ? [
                'id' => $wajibRetribusi->kecamatan->id,
                'kecamatan' => $wajibRetribusi->kecamatan->kecamatan,
            ] : null,
            'desa' => $wajibRetribusi->desa ? [
                'id' => $wajibRetribusi->desa->id,
                'desa' => $wajibRetribusi->desa->desa,
            ] : null,
            'nama_kecamatan' => $wajibRetribusi->kecamatan?->kecamatan,
            'nama_desa' => $wajibRetribusi->desa?->desa,
            'jenis_retribusi' => $wajibRetribusi->jenisRetribusi ? [
                'id' => $wajibRetribusi->jenisRetribusi->id,
                'kode' => $wajibRetribusi->jenisRetribusi->kode,
                'nama' => $wajibRetribusi->jenisRetribusi->nama,
            ] : null,
        ];

        return response()->json([
            'success' => true,
            'data' => [
                'profil' => $profil,
                'warga_qr_code' => $wajibRetribusi->qr_code,
                'sisa_tagihan' => $sisaTagihan,
                'total_sisa_tagihan' => (float) $sisaTagihan->sum('nominal'),
                'riwayat_pembayaran' => $riwayatPembayaran,
                'info_tps' => $infoTps,
                'status_pengambilan' => $statusPengambilan,
                'rumah_diambil_hari_ini' => $pickupHariIni !== null,
                'pengambilan_rumah_hari_ini' => $pickupHariIni
                    ? $this->pengambilanService->formatPickupRecord($pickupHariIni)
                    : null,
                'riwayat_pengambilan' => $riwayatPengambilan,
            ],
        ]);
    }
}
