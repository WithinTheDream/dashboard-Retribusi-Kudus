<?php

namespace App\Http\Controllers\Api\Warga;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WajibRetribusi;
use App\Models\Tagihan;
use App\Models\PengambilanSampah;
use Carbon\Carbon;

class WargaDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $wajibRetribusi = WajibRetribusi::with(['user', 'kecamatan', 'desa', 'jenisRetribusi', 'tps.kecamatan', 'tps.desa'])
            ->where('user_id', $user->id)
            ->first();

        if (!$wajibRetribusi) {
            return response()->json([
                'success' => true,
                'data' => [
                    'profil'              => null,
                    'sisa_tagihan'        => [],
                    'total_sisa_tagihan'  => 0,
                    'riwayat_pembayaran'  => [],
                    'info_tps'            => null,
                    'riwayat_pengambilan' => [],
                ]
            ]);
        }

        // Tagihan belum bayar (Sisa Tagihan)
        $sisaTagihan = Tagihan::where('wajib_retribusi_id', $wajibRetribusi->id)
            ->where('status', 'belum_bayar')
            ->orderBy('bulan', 'desc')
            ->get();

        // Riwayat Pembayaran (Tagihan lunas)
        $riwayatPembayaran = Tagihan::with('pembayaran')
            ->where('wajib_retribusi_id', $wajibRetribusi->id)
            ->where('status', 'lunas')
            ->orderBy('updated_at', 'desc')
            ->get();

        // Koordinat warga
        $wargaLat = $wajibRetribusi->getEffectiveLatitude();
        $wargaLng = $wajibRetribusi->getEffectiveLongitude();

        // Siklus Pengambilan Status
        $siklusService = app(\App\Services\SiklusPengambilanService::class);
        $statusPengambilan = $siklusService->hitungStatus($wajibRetribusi);

        // Info TPS yang ditugaskan ke warga ini
        $infoTps = null;
        $today = Carbon::today()->toDateString();

        // Cek status pengambilan sampah khusus RUMAH WARGA ini hari ini
        $pengambilanRumahHariIni = PengambilanSampah::with('petugas:id,nama_lengkap')
            ->where('wajib_retribusi_id', $wajibRetribusi->id)
            ->whereDate('tanggal_ambil', $today)
            ->latest()
            ->first();

        // Info TPS yang ditugaskan ke warga ini
        $infoTps = null;
        if ($wajibRetribusi->tps) {
            $tps = $wajibRetribusi->tps;

            // Cek status pengambilan hari ini di TPS penampungan
            $pengambilanTpsHariIni = PengambilanSampah::with('petugas:id,nama_lengkap')
                ->where('tps_id', $tps->id)
                ->whereDate('tanggal_ambil', $today)
                ->latest()
                ->first();

            $jarakKm = null;
            if ($wargaLat !== null && $wargaLng !== null) {
                $jarakKm = $tps->hitungJarakKm($wargaLat, $wargaLng);
            }

            $infoTps = [
                'id'                    => $tps->id,
                'kode_tps'              => $tps->kode_tps,
                'nama_tps'              => $tps->nama_tps,
                'alamat'                => $tps->alamat,
                'kapasitas'             => $tps->kapasitas,
                'latitude'              => $tps->latitude,
                'longitude'             => $tps->longitude,
                'warga_latitude'        => $wargaLat,
                'warga_longitude'       => $wargaLng,
                'jarak_km'              => $jarakKm,
                'kecamatan'             => $tps->kecamatan?->kecamatan,
                'desa'                  => $tps->desa?->desa,
                'qr_code'               => $tps->qr_code,
                'sudah_diambil_hari_ini' => $pengambilanRumahHariIni !== null || $pengambilanTpsHariIni !== null,
                'pengambilan_hari_ini'  => $pengambilanRumahHariIni ? [
                    'id'                => $pengambilanRumahHariIni->id,
                    'tanggal_ambil'     => $pengambilanRumahHariIni->tanggal_ambil?->format('Y-m-d'),
                    'jam_ambil'         => $pengambilanRumahHariIni->jam_ambil,
                    'status'            => $pengambilanRumahHariIni->status,
                    'volume_sampah'     => $pengambilanRumahHariIni->volume_sampah,
                    'foto_bukti'        => $pengambilanRumahHariIni->foto_bukti,
                    'catatan'           => $pengambilanRumahHariIni->catatan,
                    'nama_petugas'      => $pengambilanRumahHariIni->petugas?->nama_lengkap,
                    'metode_verifikasi' => $pengambilanRumahHariIni->metode_verifikasi,
                    'lokasi'            => 'Rumah Warga / Tempat Sampah',
                ] : ($pengambilanTpsHariIni ? [
                    'id'                => $pengambilanTpsHariIni->id,
                    'tanggal_ambil'     => $pengambilanTpsHariIni->tanggal_ambil?->format('Y-m-d'),
                    'jam_ambil'         => $pengambilanTpsHariIni->jam_ambil,
                    'status'            => $pengambilanTpsHariIni->status,
                    'volume_sampah'     => $pengambilanTpsHariIni->volume_sampah,
                    'foto_bukti'        => $pengambilanTpsHariIni->foto_bukti,
                    'catatan'           => $pengambilanTpsHariIni->catatan,
                    'nama_petugas'      => $pengambilanTpsHariIni->petugas?->nama_lengkap,
                    'metode_verifikasi' => $pengambilanTpsHariIni->metode_verifikasi,
                    'lokasi'            => 'TPS Penampungan',
                ] : null),
            ];
        }

        // Riwayat pengambilan sampah (prioritas: RUMAH WARGA INI)
        $queryRiwayat = PengambilanSampah::with(['petugas:id,nama_lengkap'])
            ->where(function ($q) use ($wajibRetribusi) {
                $q->where('wajib_retribusi_id', $wajibRetribusi->id);
                // Fallback jika belum pernah ada scan spesifik warga tapi ada di TPS
                if ($wajibRetribusi->tps_id) {
                    $q->orWhere(function ($sub) use ($wajibRetribusi) {
                        $sub->where('tps_id', $wajibRetribusi->tps_id)
                            ->whereNull('wajib_retribusi_id');
                    });
                }
            })
            ->orderBy('tanggal_ambil', 'desc')
            ->orderBy('jam_ambil', 'desc')
            ->limit(15);

        $riwayatPengambilan = $queryRiwayat->get()->map(function ($p) use ($wajibRetribusi) {
            $isRumah = $p->wajib_retribusi_id == $wajibRetribusi->id;
            return [
                'id'                => $p->id,
                'tanggal_ambil'     => $p->tanggal_ambil?->format('Y-m-d'),
                'jam_ambil'         => $p->jam_ambil,
                'status'            => $p->status,
                'volume_sampah'     => $p->volume_sampah,
                'foto_bukti'        => $p->foto_bukti,
                'catatan'           => $p->catatan,
                'nama_petugas'      => $p->petugas?->nama_lengkap,
                'metode_verifikasi' => $p->metode_verifikasi,
                'tipe_lokasi'       => $isRumah ? 'Rumah Pelanggan' : 'TPS Wilayah',
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'profil'                     => $wajibRetribusi,
                'warga_qr_code'              => $wajibRetribusi->qr_code,
                'status_pengambilan'         => $statusPengambilan,
                'rumah_diambil_hari_ini'     => $statusPengambilan['sudah_diambil'],
                'pengambilan_rumah_hari_ini' => $pengambilanRumahHariIni ? [
                    'id'            => $pengambilanRumahHariIni->id,
                    'jam_ambil'     => $pengambilanRumahHariIni->jam_ambil,
                    'volume_sampah' => $pengambilanRumahHariIni->volume_sampah,
                    'foto_bukti'    => $pengambilanRumahHariIni->foto_bukti,
                    'catatan'       => $pengambilanRumahHariIni->catatan,
                    'nama_petugas'  => $pengambilanRumahHariIni->petugas?->nama_lengkap,
                ] : null,
                'sisa_tagihan'               => $sisaTagihan,
                'total_sisa_tagihan'         => $sisaTagihan->sum('nominal'),
                'riwayat_pembayaran'         => $riwayatPembayaran,
                'info_tps'                   => $infoTps,
                'riwayat_pengambilan'        => $riwayatPengambilan,
            ]
        ]);
    }
}
