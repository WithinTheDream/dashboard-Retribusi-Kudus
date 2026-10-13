<?php

namespace App\Http\Controllers\Api\Petugas;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tps;
use App\Models\PengambilanSampah;
use App\Models\PenugasanWilayah;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class PengambilanSampahController extends Controller
{
    /**
     * Daftar seluruh TPS beserta status pengambilan hari ini dan rute.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Cek penugasan wilayah petugas
        $penugasans = PenugasanWilayah::where('user_id', $user->id)->get();
        $assignedKecamatanIds = $penugasans->pluck('kecamatan_id')->filter()->unique()->toArray();

        $query = Tps::with(['kecamatan', 'desa'])
            ->where('status_aktif', true);

        // Jika petugas ditugaskan ke kecamatan tertentu, bisa filter atau prioritaskan
        if (!empty($assignedKecamatanIds) && $request->boolean('filter_wilayah', false)) {
            $query->whereIn('kecamatan_id', $assignedKecamatanIds);
        }

        $allTps = $query->get();

        $latUser = $request->filled('lat') && is_numeric($request->lat) ? (float) $request->lat : null;
        $longUser = $request->filled('long') && is_numeric($request->long) ? (float) $request->long : null;

        $today = Carbon::today()->toDateString();

        $data = $allTps->map(function ($tps) use ($latUser, $longUser, $today, $assignedKecamatanIds) {
            $pengambilanHariIni = PengambilanSampah::with('petugas:id,nama_lengkap')
                ->where('tps_id', $tps->id)
                ->whereDate('tanggal_ambil', $today)
                ->latest()
                ->first();

            $totalWarga = $tps->wajibRetribusis()->count();

            $jarak = null;
            if ($latUser !== null && $longUser !== null) {
                $jarak = $tps->hitungJarakKm($latUser, $longUser);
            }

            return [
                'id'                   => $tps->id,
                'kode_tps'             => $tps->kode_tps,
                'nama_tps'             => $tps->nama_tps,
                'alamat'               => $tps->alamat,
                'kapasitas'            => $tps->kapasitas,
                'latitude'             => $tps->latitude,
                'longitude'            => $tps->longitude,
                'qr_code'              => $tps->qr_code,
                'kecamatan_id'         => $tps->kecamatan_id,
                'nama_kecamatan'       => $tps->kecamatan?->kecamatan,
                'desa_id'              => $tps->desa_id,
                'nama_desa'            => $tps->desa?->desa,
                'is_wilayah_tugas'     => in_array($tps->kecamatan_id, $assignedKecamatanIds),
                'total_warga'          => $totalWarga,
                'sudah_diambil_hari_ini'=> $pengambilanHariIni !== null,
                'pengambilan_terakhir' => $pengambilanHariIni ? [
                    'id'            => $pengambilanHariIni->id,
                    'jam_ambil'     => $pengambilanHariIni->jam_ambil,
                    'volume_sampah' => $pengambilanHariIni->volume_sampah,
                    'status'        => $pengambilanHariIni->status,
                    'petugas'       => $pengambilanHariIni->petugas?->nama_lengkap,
                    'catatan'       => $pengambilanHariIni->catatan,
                ] : null,
                'jarak_km'             => $jarak,
            ];
        });

        // Urutkan berdasarkan jarak terdekat jika ada koordinat user
        if ($latUser !== null && $longUser !== null) {
            $data = $data->sortBy('jarak_km')->values();
        }

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * Detail TPS termasuk riwayat pengambilan sampah & daftar warga.
     */
    public function show($id)
    {
        $tps = Tps::with(['kecamatan', 'desa'])->findOrFail($id);

        $riwayatPengambilan = PengambilanSampah::with('petugas:id,nama_lengkap')
            ->where('tps_id', $tps->id)
            ->orderBy('tanggal_ambil', 'desc')
            ->orderBy('jam_ambil', 'desc')
            ->limit(10)
            ->get();

        $daftarWarga = $tps->wajibRetribusis()
            ->with(['desa', 'kecamatan'])
            ->select('id', 'kode', 'nama_lengkap', 'alamat', 'rt', 'rw', 'desa_id', 'kecamatan_id', 'latitude', 'longitude', 'lat', 'lokasi_long')
            ->get();

        $today = Carbon::today()->toDateString();
        $pengambilanHariIni = PengambilanSampah::where('tps_id', $tps->id)
            ->whereDate('tanggal_ambil', $today)
            ->first();

        return response()->json([
            'success' => true,
            'data'    => [
                'tps'                  => $tps,
                'sudah_diambil_hari_ini' => $pengambilanHariIni !== null,
                'pengambilan_hari_ini' => $pengambilanHariIni,
                'riwayat_pengambilan'  => $riwayatPengambilan,
                'total_warga'          => $daftarWarga->count(),
                'daftar_warga'         => $daftarWarga,
            ]
        ]);
    }

    /**
     * Validasi Scan QR Code tempat sampah / stiker rumah warga (atau TPS).
     */
    public function scanQr(Request $request)
    {
        $request->validate([
            'qr_code' => ['required', 'string'],
        ]);

        $qrCode = trim($request->qr_code);
        $today = Carbon::today()->toDateString();

        // 1. Cek apakah QR Code milik Tempat Sampah / Objek Rumah Warga
        $warga = \App\Models\WajibRetribusi::with(['kecamatan', 'desa', 'tps', 'jenisRetribusi'])
            ->where(function ($q) use ($qrCode) {
                $q->where('qr_code', $qrCode)
                  ->orWhere('kode', $qrCode)
                  ->orWhere('kode', str_replace('QR-', '', $qrCode));
            })
            ->first();

        if ($warga) {
            $pengambilanHariIni = PengambilanSampah::with('petugas:id,nama_lengkap')
                ->where('wajib_retribusi_id', $warga->id)
                ->whereDate('tanggal_ambil', $today)
                ->latest()
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'QR Code tempat sampah warga berhasil divalidasi.',
                'target'  => 'warga',
                'data'    => [
                    'warga' => [
                        'id'             => $warga->id,
                        'kode'           => $warga->kode,
                        'qr_code'        => $warga->qr_code,
                        'nama_lengkap'   => $warga->nama_lengkap,
                        'nama_usaha'     => $warga->nama_usaha,
                        'alamat'         => $warga->alamat,
                        'rt'             => $warga->rt,
                        'rw'             => $warga->rw,
                        'no_hp'          => $warga->no_hp,
                        'desa'           => $warga->desa?->desa,
                        'kecamatan'      => $warga->kecamatan?->kecamatan,
                        'jenis'          => $warga->jenisRetribusi?->nama_jenis ?? 'Retribusi Rumah Tangga',
                    ],
                    'tps'                   => $warga->tps,
                    'sudah_diambil_hari_ini'=> $pengambilanHariIni !== null,
                    'pengambilan_hari_ini'  => $pengambilanHariIni,
                ]
            ]);
        }

        // 2. Fallback: Cek jika QR Code milik TPS penampungan
        $tps = Tps::with(['kecamatan', 'desa'])
            ->where('status_aktif', true)
            ->where(function ($q) use ($qrCode) {
                $q->where('qr_code', $qrCode)
                  ->orWhere('kode_tps', $qrCode);
            })
            ->first();

        if ($tps) {
            $pengambilanHariIni = PengambilanSampah::with('petugas:id,nama_lengkap')
                ->where('tps_id', $tps->id)
                ->whereDate('tanggal_ambil', $today)
                ->first();

            return response()->json([
                'success' => true,
                'message' => 'QR Code TPS berhasil divalidasi.',
                'target'  => 'tps',
                'data'    => [
                    'tps'                  => $tps,
                    'sudah_diambil_hari_ini' => $pengambilanHariIni !== null,
                    'pengambilan_hari_ini' => $pengambilanHariIni,
                    'total_warga'          => $tps->wajibRetribusis()->count(),
                ]
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'QR Code tidak dikenali sebagai stiker tempat sampah warga maupun TPS resmi Kudus.',
        ], 404);
    }

    /**
     * Daftar warga/pelanggan rute keliling pengambilan sampah.
     */
    public function daftarWargaRute(Request $request)
    {
        $tpsId = $request->query('tps_id');
        $today = Carbon::today()->toDateString();

        $query = \App\Models\WajibRetribusi::with(['desa', 'kecamatan', 'tps']);

        if ($tpsId) {
            $query->where('tps_id', $tpsId);
        }

        $wargas = $query->limit(50)->get();

        $data = $wargas->map(function ($w) use ($today) {
            $ambilHariIni = PengambilanSampah::with('petugas:id,nama_lengkap')
                ->where('wajib_retribusi_id', $w->id)
                ->whereDate('tanggal_ambil', $today)
                ->latest()
                ->first();

            return [
                'id'                   => $w->id,
                'kode'                 => $w->kode,
                'qr_code'              => $w->qr_code,
                'nama_lengkap'         => $w->nama_lengkap,
                'alamat'               => $w->alamat,
                'rt'                   => $w->rt,
                'rw'                   => $w->rw,
                'desa'                 => $w->desa?->desa,
                'kecamatan'            => $w->kecamatan?->kecamatan,
                'tps_id'               => $w->tps_id,
                'nama_tps'             => $w->tps?->nama_tps,
                'sudah_diambil_hari_ini'=> $ambilHariIni !== null,
                'pengambilan_terakhir' => $ambilHariIni ? [
                    'jam_ambil'     => $ambilHariIni->jam_ambil,
                    'volume_sampah' => $ambilHariIni->volume_sampah,
                    'petugas'       => $ambilHariIni->petugas?->nama_lengkap,
                ] : null,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * Simpan catatan pengambilan sampah oleh petugas.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'wajib_retribusi_id' => ['nullable', 'exists:wajib_retribusis,id'],
            'tps_id'            => ['nullable', 'exists:tps,id'],
            'volume_sampah'     => ['required', 'string', 'max:100'],
            'catatan'           => ['nullable', 'string', 'max:500'],
            'foto_bukti'        => ['nullable'],
            'metode_verifikasi' => ['nullable', 'in:qr_scan,manual,gps'],
        ]);

        $tpsId = $validated['tps_id'] ?? null;
        $wajibRetribusiId = $validated['wajib_retribusi_id'] ?? null;

        // Jika ada warga tapi tps_id tidak dikirim, ambil tps_id warga
        if ($wajibRetribusiId && !$tpsId) {
            $warga = \App\Models\WajibRetribusi::find($wajibRetribusiId);
            $tpsId = $warga?->tps_id;
        }

        if (!$tpsId && !$wajibRetribusiId) {
            return response()->json([
                'success' => false,
                'message' => 'Wajib menyertakan target warga atau TPS penampungan.',
            ], 422);
        }

        $user = $request->user();
        $fotoPath = null;

        // Handle upload file foto bukti
        if ($request->hasFile('foto_bukti')) {
            $path = $request->file('foto_bukti')->store('pengambilan_sampah', 'public');
            $fotoPath = Storage::url($path);
        } elseif ($request->filled('foto_bukti') && is_string($request->foto_bukti)) {
            $fotoPath = $request->foto_bukti;
        }

        $pengambilan = PengambilanSampah::create([
            'tps_id'            => $tpsId,
            'petugas_id'        => $user->id,
            'wajib_retribusi_id'=> $wajibRetribusiId,
            'tanggal_ambil'     => Carbon::today()->toDateString(),
            'jam_ambil'         => Carbon::now()->format('H:i:s'),
            'status'            => 'selesai',
            'volume_sampah'     => $validated['volume_sampah'],
            'catatan'           => $validated['catatan'] ?? null,
            'foto_bukti'        => $fotoPath,
            'metode_verifikasi' => $validated['metode_verifikasi'] ?? 'qr_scan',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengambilan sampah di rumah warga berhasil dicatat!',
            'data'    => $pengambilan->load(['tps.kecamatan', 'tps.desa', 'petugas:id,nama_lengkap', 'wajibRetribusi']),
        ], 201);
    }

    /**
     * Riwayat pengambilan sampah yang dilakukan oleh petugas ini.
     */
    public function riwayat(Request $request)
    {
        $user = $request->user();

        $query = PengambilanSampah::with(['tps.kecamatan', 'tps.desa', 'wajibRetribusi'])
            ->where('petugas_id', $user->id)
            ->orderBy('tanggal_ambil', 'desc')
            ->orderBy('jam_ambil', 'desc');

        if ($request->boolean('hari_ini', false)) {
            $query->whereDate('tanggal_ambil', Carbon::today());
        }

        $riwayat = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $riwayat,
        ]);
    }
}

