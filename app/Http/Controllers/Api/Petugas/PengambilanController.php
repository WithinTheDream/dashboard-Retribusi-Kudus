<?php

namespace App\Http\Controllers\Api\Petugas;

use App\Http\Controllers\Controller;
use App\Models\PengambilanSampah;
use App\Models\Tps;
use App\Models\WajibRetribusi;
use App\Services\AuditLogService;
use App\Services\FcmNotificationService;
use App\Services\PengambilanService;
use App\Services\SiklusPengambilanService;
use App\Services\WilayahAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PengambilanController extends Controller
{
    public function __construct(
        private readonly PengambilanService $pengambilanService,
        private readonly FcmNotificationService $fcm,
    ) {}

    public function tps(Request $request)
    {
        $validated = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'long' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $user = $request->user();
        $assignments = WilayahAccessService::getAssignments($user, WilayahAccessService::TIPE_PENGAMBILAN);

        if ($assignments->isEmpty()) {
            return response()->json([
                'success' => true,
                'has_assignment' => false,
                'message' => 'Anda belum memiliki penugasan wilayah pengambilan sampah.',
                'data' => [],
            ]);
        }

        $query = Tps::with(['kecamatan', 'desa'])
            ->where('status_aktif', true);

        WilayahAccessService::applyToTpsQuery($query, $assignments);
        $tpsModels = $query->orderBy('nama_tps')->get();

        if ($tpsModels->isEmpty()) {
            return response()->json([
                'success' => true,
                'has_assignment' => true,
                'data' => [],
            ]);
        }

        $tpsIds = $tpsModels->pluck('id')->all();

        // Batch-load seluruh warga aktif dalam wilayah petugas yang terhubung ke TPS tersebut (hindari N+1)
        $wrQuery = WajibRetribusi::where('status_aktif', true)
            ->whereIn('tps_id', $tpsIds);
        WilayahAccessService::applyToWajibRetribusiQuery($wrQuery, $assignments);
        $wargasByTps = $wrQuery->get()->groupBy('tps_id');

        $allWrIds = $wargasByTps->flatten()->pluck('id')->all();
        $latestWrLogs = $this->loadLatestLogsByColumn('warga', 'wajib_retribusi_id', $allWrIds);
        $latestTpsLogs = $this->loadLatestLogsByColumn('tps', 'tps_id', $tpsIds);

        $latUser = isset($validated['lat']) ? (float) $validated['lat'] : null;
        $longUser = isset($validated['long']) ? (float) $validated['long'] : null;

        $tpsList = $tpsModels->map(function (Tps $tps) use ($wargasByTps, $latestWrLogs, $latestTpsLogs, $latUser, $longUser) {
            $tpsLastLog = $latestTpsLogs->get($tps->id);
            $tpsStatus = $this->pengambilanService->buildStatusFromLog($tpsLastLog, $tps);

            /** @var Collection<int, WajibRetribusi> $wargas */
            $wargas = $wargasByTps->get($tps->id, collect());
            $totalWarga = $wargas->count();
            $wargaSelesai = 0;
            $wargaTerlambat = 0;
            $wargaBelumPernah = 0;
            $wargaMenunggu = 0;

            foreach ($wargas as $wr) {
                $st = $this->pengambilanService->buildStatusFromLog($latestWrLogs->get($wr->id), $tps);
                match ($st['status']) {
                    SiklusPengambilanService::STATUS_SUDAH_DIAMBIL => $wargaSelesai++,
                    SiklusPengambilanService::STATUS_TERLAMBAT => $wargaTerlambat++,
                    SiklusPengambilanService::STATUS_BELUM_PERNAH => $wargaBelumPernah++,
                    default => $wargaMenunggu++,
                };
            }

            $wargaBelum = max(0, $totalWarga - $wargaSelesai);
            $semuaWargaSelesai = $totalWarga > 0
                ? ($wargaBelum === 0)
                : (bool) $tpsStatus['sudah_diambil_hari_ini'];

            $jarakKm = ($latUser !== null && $longUser !== null)
                ? $tps->hitungJarakKm($latUser, $longUser)
                : null;

            return [
                'id' => $tps->id,
                'kode_tps' => $tps->kode_tps,
                'qr_code' => $tps->qr_code,
                'nama_tps' => $tps->nama_tps,
                'alamat' => $tps->alamat,
                'kecamatan_id' => $tps->kecamatan_id,
                'desa_id' => $tps->desa_id,
                'kecamatan' => $tps->kecamatan?->kecamatan,
                'desa' => $tps->desa?->desa,
                'nama_kecamatan' => $tps->kecamatan?->kecamatan,
                'nama_desa' => $tps->desa?->desa,
                'latitude' => $tps->latitude,
                'longitude' => $tps->longitude,
                'kapasitas' => $tps->kapasitas,
                'jadwal_hari' => $tps->jadwal_hari,
                'interval_hari' => $tps->interval_hari,
                'interval_override_hari' => $tps->interval_override_hari,
                'is_wilayah_tugas' => true,
                'jarak_km' => $jarakKm,
                // Progres pengambilan warga per zona TPS
                'jumlah_warga' => $totalWarga,
                'total_warga' => $totalWarga,
                'warga_selesai' => $wargaSelesai,
                'warga_belum' => $wargaBelum,
                'warga_terlambat' => $wargaTerlambat,
                'warga_belum_pernah' => $wargaBelumPernah,
                'warga_menunggu' => $wargaMenunggu,
                'semua_warga_selesai' => $semuaWargaSelesai,
                // Status pengambilan langsung TPS (backward-compatible)
                'status_pengambilan' => $tpsStatus,
                'sudah_diambil_hari_ini' => (bool) $tpsStatus['sudah_diambil_hari_ini'],
                'tps_sudah_diambil_hari_ini' => (bool) $tpsStatus['sudah_diambil_hari_ini'],
                'pengambilan_terakhir' => $tpsStatus['pengambilan_terakhir'],
            ];
        });

        if ($latUser !== null && $longUser !== null) {
            $tpsList = $tpsList->sortBy(fn (array $item) => $item['jarak_km'] ?? INF)->values();
        } else {
            $tpsList = $tpsList->sort(function (array $a, array $b) {
                $aHasPending = $a['warga_belum'] > 0 ? 0 : 1;
                $bHasPending = $b['warga_belum'] > 0 ? 0 : 1;
                if ($aHasPending !== $bHasPending) {
                    return $aHasPending <=> $bHasPending;
                }
                if ($a['warga_terlambat'] !== $b['warga_terlambat']) {
                    return $b['warga_terlambat'] <=> $a['warga_terlambat'];
                }

                return strcmp($a['nama_tps'], $b['nama_tps']);
            })->values();
        }

        return response()->json([
            'success' => true,
            'has_assignment' => true,
            'data' => $tpsList,
        ]);
    }

    public function showTps(Request $request, Tps $tps)
    {
        if (! $tps->status_aktif) {
            return response()->json([
                'success' => false,
                'message' => 'TPS tidak aktif atau tidak ditemukan.',
            ], 404);
        }

        $user = $request->user();
        if (! WilayahAccessService::canAccessTps($user, $tps)) {
            return response()->json([
                'success' => false,
                'message' => 'TPS ini berada di luar cakupan wilayah penugasan pengambilan Anda.',
            ], 403);
        }

        $tps->load(['kecamatan', 'desa']);
        $assignments = WilayahAccessService::getAssignments($user, WilayahAccessService::TIPE_PENGAMBILAN);
        $tpsStatus = $this->pengambilanService->buildStatusForTps($tps);

        $riwayat = PengambilanSampah::with('petugas:id,nama_lengkap')
            ->where('tipe_target', 'tps')
            ->where('tps_id', $tps->id)
            ->latest('waktu_pengambilan')
            ->limit(10)
            ->get()
            ->map(fn (PengambilanSampah $p) => $this->pengambilanService->formatPickupRecord($p))
            ->values();

        $wrQuery = WajibRetribusi::with(['kecamatan', 'desa'])
            ->where('status_aktif', true)
            ->where('tps_id', $tps->id);
        WilayahAccessService::applyToWajibRetribusiQuery($wrQuery, $assignments);
        $wargas = $wrQuery->orderBy('nama_lengkap')->get();

        $latestWrLogs = $this->loadLatestLogsByColumn('warga', 'wajib_retribusi_id', $wargas->pluck('id')->all());
        $daftarWarga = $wargas->map(function (WajibRetribusi $wr) use ($tps, $latestWrLogs) {
            $st = $this->pengambilanService->buildStatusFromLog($latestWrLogs->get($wr->id), $tps);

            return [
                'id' => $wr->id,
                'kode' => $wr->kode,
                'qr_code' => $wr->qr_code,
                'nama_lengkap' => $wr->nama_lengkap,
                'alamat' => $wr->alamat,
                'rt' => $wr->rt,
                'rw' => $wr->rw,
                'latitude' => $wr->latitude,
                'longitude' => $wr->longitude,
                'desa' => $wr->desa?->desa,
                'kecamatan' => $wr->kecamatan?->kecamatan,
                'status' => $st['status'],
                'prioritas' => $st['prioritas'],
                'sudah_diambil_hari_ini' => $st['sudah_diambil_hari_ini'],
            ];
        })->sortBy('prioritas')->values();

        $wargaSelesai = $daftarWarga->where('status', SiklusPengambilanService::STATUS_SUDAH_DIAMBIL)->count();
        $wargaTerlambat = $daftarWarga->where('status', SiklusPengambilanService::STATUS_TERLAMBAT)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'tps' => [
                    'id' => $tps->id,
                    'kode_tps' => $tps->kode_tps,
                    'qr_code' => $tps->qr_code,
                    'nama_tps' => $tps->nama_tps,
                    'alamat' => $tps->alamat,
                    'kapasitas' => $tps->kapasitas,
                    'jadwal_hari' => $tps->jadwal_hari,
                    'interval_hari' => $tps->interval_hari,
                    'interval_override_hari' => $tps->interval_override_hari,
                    'latitude' => $tps->latitude,
                    'longitude' => $tps->longitude,
                    'nama_kecamatan' => $tps->kecamatan?->kecamatan,
                    'nama_desa' => $tps->desa?->desa,
                ],
                'status_pengambilan' => $tpsStatus,
                'sudah_diambil_hari_ini' => $tpsStatus['sudah_diambil_hari_ini'],
                'total_warga' => $daftarWarga->count(),
                'warga_selesai' => $wargaSelesai,
                'warga_belum' => max(0, $daftarWarga->count() - $wargaSelesai),
                'warga_terlambat' => $wargaTerlambat,
                'riwayat_pengambilan' => $riwayat,
                'daftar_warga' => $daftarWarga,
            ],
        ]);
    }

    public function ruteWarga(Request $request)
    {
        $validated = $request->validate([
            'tps_id' => ['nullable', 'integer', 'exists:tps,id'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'long' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $user = $request->user();
        $assignments = WilayahAccessService::getAssignments($user, WilayahAccessService::TIPE_PENGAMBILAN);

        if ($assignments->isEmpty()) {
            return response()->json([
                'success' => true,
                'has_assignment' => false,
                'message' => 'Anda belum memiliki penugasan wilayah pengambilan sampah.',
                'data' => [],
            ]);
        }

        $query = WajibRetribusi::with(['kecamatan', 'desa', 'jenisRetribusi', 'tps'])
            ->where('status_aktif', true);

        WilayahAccessService::applyToWajibRetribusiQuery($query, $assignments);

        if (! empty($validated['tps_id'])) {
            $tps = Tps::where('status_aktif', true)->findOrFail($validated['tps_id']);
            if (! WilayahAccessService::canAccessTps($user, $tps)) {
                return response()->json([
                    'success' => false,
                    'message' => 'TPS tersebut berada di luar wilayah penugasan Anda.',
                ], 403);
            }
            $query->where('tps_id', $tps->id);
        }

        $wargas = $query->orderBy('nama_lengkap')->get();
        $latestLogs = $this->loadLatestLogsByColumn('warga', 'wajib_retribusi_id', $wargas->pluck('id')->all());

        $latUser = isset($validated['lat']) ? (float) $validated['lat'] : null;
        $longUser = isset($validated['long']) ? (float) $validated['long'] : null;

        $wargaList = $wargas->map(function (WajibRetribusi $wr) use ($latestLogs, $latUser, $longUser) {
            $status = $this->pengambilanService->buildStatusFromLog($latestLogs->get($wr->id), $wr->tps);
            $jarakKm = $this->haversineKm(
                $latUser,
                $longUser,
                $wr->latitude !== null ? (float) $wr->latitude : null,
                $wr->longitude !== null ? (float) $wr->longitude : null,
            );

            return [
                'id' => $wr->id,
                'kode' => $wr->kode,
                'kode_wajib_retribusi' => $wr->kode,
                'qr_code' => $wr->qr_code,
                'nama_lengkap' => $wr->nama_lengkap,
                'nama_usaha' => $wr->nama_usaha,
                'alamat' => $wr->alamat,
                'rt' => $wr->rt,
                'rw' => $wr->rw,
                'no_hp' => $wr->no_hp,
                'latitude' => $wr->latitude,
                'longitude' => $wr->longitude,
                'kecamatan' => $wr->kecamatan?->kecamatan,
                'desa' => $wr->desa?->desa,
                'jenis_retribusi' => $wr->jenisRetribusi?->nama,
                'tps_id' => $wr->tps_id,
                'tps_nama' => $wr->tps?->nama_tps,
                'nama_tps' => $wr->tps?->nama_tps,
                'jarak_km' => $jarakKm,
                // Status 4 tingkat & prioritas kunjungan top-level
                'status' => $status['status'],
                'prioritas' => $status['prioritas'],
                'label_status' => $status['label'],
                'warna_status' => $status['warna'],
                'terakhir_diambil_teks' => $status['terakhir_diambil_teks'],
                'pengambilan_terakhir' => $status['pengambilan_terakhir'],
                // Backward-compatible nested object & flag
                'status_pengambilan' => $status,
                'sudah_diambil_hari_ini' => $status['sudah_diambil_hari_ini'],
            ];
        });

        // Urutkan berdasarkan prioritas urgensi (terlambat -> belum_pernah -> menunggu -> sudah_diambil),
        // lalu jarak terdekat jika koordinat petugas dikirim, lalu nama.
        $sorted = $wargaList->sort(function (array $a, array $b) use ($latUser, $longUser) {
            if ($a['prioritas'] !== $b['prioritas']) {
                return $a['prioritas'] <=> $b['prioritas'];
            }
            if ($latUser !== null && $longUser !== null) {
                $aDist = $a['jarak_km'] ?? INF;
                $bDist = $b['jarak_km'] ?? INF;
                if ($aDist !== $bDist) {
                    return $aDist <=> $bDist;
                }
            }

            return strcmp($a['nama_lengkap'], $b['nama_lengkap']);
        })->values()->map(function (array $item, int $idx) {
            $item['urutan_kunjungan'] = $idx + 1;

            return $item;
        });

        return response()->json([
            'success' => true,
            'has_assignment' => true,
            'urutan_metode' => ($latUser !== null && $longUser !== null)
                ? 'prioritas_dan_jarak_haversine'
                : 'prioritas_siklus',
            'data' => $sorted,
        ]);
    }

    public function scanQr(Request $request)
    {
        $validated = $request->validate([
            'qr_code' => ['required', 'string', 'max:100'],
            'tps_id' => ['nullable', 'integer', 'exists:tps,id'],
        ]);

        $user = $request->user();
        $code = trim($validated['qr_code']);
        $contextTpsId = isset($validated['tps_id']) ? (int) $validated['tps_id'] : null;

        if ($contextTpsId !== null) {
            $contextTps = Tps::where('status_aktif', true)->findOrFail($contextTpsId);
            if (! WilayahAccessService::canAccessTps($user, $contextTps)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Konteks TPS berada di luar cakupan wilayah penugasan pengambilan Anda.',
                ], 403);
            }
        }

        // 1. Cek apakah QR Code milik Wajib Retribusi
        $wr = WajibRetribusi::with(['kecamatan', 'desa', 'jenisRetribusi', 'tps'])
            ->where('qr_code', $code)
            ->where('status_aktif', true)
            ->first();

        if ($wr) {
            if (! WilayahAccessService::canAccessWajibRetribusi($user, $wr, WilayahAccessService::TIPE_PENGAMBILAN)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Wajib Retribusi ini berada di luar cakupan wilayah penugasan pengambilan Anda.',
                ], 403);
            }

            $status = $this->pengambilanService->buildStatusForWajibRetribusi($wr);
            $sesuaiTpsRute = $contextTpsId === null || (int) $wr->tps_id === $contextTpsId;

            return response()->json([
                'success' => true,
                'target' => 'warga',
                'data' => [
                    'warga' => [
                        'id' => $wr->id,
                        'kode' => $wr->kode,
                        'qr_code' => $wr->qr_code,
                        'nama_lengkap' => $wr->nama_lengkap,
                        'nama_usaha' => $wr->nama_usaha,
                        'alamat' => $wr->alamat,
                        'rt' => $wr->rt,
                        'rw' => $wr->rw,
                        'desa' => $wr->desa?->desa,
                        'kecamatan' => $wr->kecamatan?->kecamatan,
                        'latitude' => $wr->latitude,
                        'longitude' => $wr->longitude,
                        'tps_id' => $wr->tps_id,
                    ],
                    'tps' => $wr->tps ? [
                        'id' => $wr->tps->id,
                        'nama_tps' => $wr->tps->nama_tps,
                        'kode_tps' => $wr->tps->kode_tps,
                    ] : null,
                    'sesuai_tps_rute' => $sesuaiTpsRute,
                    'status_pengambilan' => $status,
                    'sudah_diambil_hari_ini' => $status['sudah_diambil_hari_ini'],
                    'peringatan_siklus' => $status['peringatan_siklus'],
                ],
            ]);
        }

        // 2. Cek apakah QR Code milik TPS
        $tps = Tps::with(['kecamatan', 'desa'])
            ->where('qr_code', $code)
            ->where('status_aktif', true)
            ->first();

        if ($tps) {
            if (! WilayahAccessService::canAccessTps($user, $tps)) {
                return response()->json([
                    'success' => false,
                    'message' => 'TPS ini berada di luar cakupan wilayah penugasan pengambilan Anda.',
                ], 403);
            }

            $status = $this->pengambilanService->buildStatusForTps($tps);

            return response()->json([
                'success' => true,
                'target' => 'tps',
                'data' => [
                    'warga' => null,
                    'tps' => [
                        'id' => $tps->id,
                        'kode_tps' => $tps->kode_tps,
                        'qr_code' => $tps->qr_code,
                        'nama_tps' => $tps->nama_tps,
                        'alamat' => $tps->alamat,
                        'desa' => $tps->desa?->desa,
                        'kecamatan' => $tps->kecamatan?->kecamatan,
                        'latitude' => $tps->latitude,
                        'longitude' => $tps->longitude,
                        'jadwal_hari' => $tps->jadwal_hari,
                    ],
                    'sesuai_tps_rute' => $contextTpsId === null || $tps->id === $contextTpsId,
                    'status_pengambilan' => $status,
                    'sudah_diambil_hari_ini' => $status['sudah_diambil_hari_ini'],
                    'peringatan_siklus' => $status['peringatan_siklus'],
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'QR Code tidak terdaftar atau sudah tidak aktif.',
        ], 404);
    }

    public function riwayat(Request $request)
    {
        $validated = $request->validate([
            'hari_ini' => ['nullable', 'boolean'],
            'tipe_target' => ['nullable', 'in:warga,tps'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $user = $request->user();
        $assignments = WilayahAccessService::getAssignments($user, WilayahAccessService::TIPE_PENGAMBILAN);
        if ($assignments->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki penugasan pengambilan sampah.',
            ], 403);
        }

        $query = PengambilanSampah::with(['tps:id,kode_tps,nama_tps', 'wajibRetribusi:id,kode,nama_lengkap,alamat', 'petugas:id,nama_lengkap'])
            ->where('petugas_id', $user->id)
            ->orderByDesc('tanggal_pengambilan')
            ->orderByDesc('waktu_pengambilan');

        if ($request->boolean('hari_ini', false)) {
            $query->whereDate('tanggal_pengambilan', now()->toDateString());
        }

        if (! empty($validated['tipe_target'])) {
            $query->where('tipe_target', $validated['tipe_target']);
        }

        $paginated = $query->paginate((int) ($validated['per_page'] ?? 20));
        $items = collect($paginated->items())
            ->map(fn (PengambilanSampah $p) => $this->pengambilanService->formatPickupRecord($p))
            ->values();

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'wajib_retribusi_id' => ['nullable', 'integer', 'exists:wajib_retribusis,id', 'required_without:tps_id'],
            'tps_id' => ['nullable', 'integer', 'exists:tps,id', 'required_without:wajib_retribusi_id'],
            'volume_sampah' => ['required', 'string', 'in:sedikit,normal,penuh,sangat_penuh'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'metode_verifikasi' => ['nullable', 'string', 'in:qr_scan,manual'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'foto_bukti.image' => 'Foto bukti harus berupa berkas gambar yang valid (JPG/PNG).',
        ]);

        $user = $request->user();
        $isWargaTarget = ! empty($validated['wajib_retribusi_id']);
        $today = now()->toDateString();

        $warga = null;
        $tps = null;

        if ($isWargaTarget) {
            $warga = WajibRetribusi::where('status_aktif', true)->findOrFail($validated['wajib_retribusi_id']);
            if (! WilayahAccessService::canAccessWajibRetribusi($user, $warga, WilayahAccessService::TIPE_PENGAMBILAN)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Wajib Retribusi ini berada di luar wilayah penugasan pengambilan Anda.',
                ], 403);
            }
            $tipeTarget = 'warga';
            $targetKey = 'warga:'.$warga->id;
            $tpsId = $validated['tps_id'] ?? $warga->tps_id;

            // Jika tps_id dikirim bersama warga, pastikan TPS juga valid dalam wilayah petugas
            if (! empty($validated['tps_id'])) {
                $tpsContext = Tps::where('status_aktif', true)->findOrFail($validated['tps_id']);
                if (! WilayahAccessService::canAccessTps($user, $tpsContext)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'TPS ini berada di luar wilayah penugasan pengambilan Anda.',
                    ], 403);
                }
                $tpsId = $tpsContext->id;
            }
        } else {
            $tps = Tps::where('status_aktif', true)->findOrFail($validated['tps_id']);
            if (! WilayahAccessService::canAccessTps($user, $tps)) {
                return response()->json([
                    'success' => false,
                    'message' => 'TPS ini berada di luar wilayah penugasan pengambilan Anda.',
                ], 403);
            }
            $tipeTarget = 'tps';
            $targetKey = 'tps:'.$tps->id;
            $tpsId = $tps->id;
        }

        $fotoPath = null;
        if ($request->hasFile('foto_bukti')) {
            $ext = strtolower($request->file('foto_bukti')->getClientOriginalExtension() ?: 'jpg');
            $fotoPath = $request->file('foto_bukti')->storeAs(
                'pengambilan_bukti',
                'pickup_'.Str::uuid().'.'.$ext,
                'public'
            );
        }

        $result = DB::transaction(function () use ($validated, $user, $tipeTarget, $targetKey, $warga, $tpsId, $today, $fotoPath) {
            $alreadyExists = PengambilanSampah::where('target_key', $targetKey)
                ->whereDate('tanggal_pengambilan', $today)
                ->lockForUpdate()
                ->exists();

            if ($alreadyExists) {
                return ['duplicate' => true];
            }

            $record = PengambilanSampah::create([
                'tipe_target' => $tipeTarget,
                'target_key' => $targetKey,
                'wajib_retribusi_id' => $warga?->id,
                'tps_id' => $tpsId,
                'petugas_id' => $user->id,
                'tanggal_pengambilan' => $today,
                'waktu_pengambilan' => now(),
                'volume_sampah' => $validated['volume_sampah'],
                'catatan' => $validated['catatan'] ?? null,
                'metode_verifikasi' => $validated['metode_verifikasi'] ?? 'qr_scan',
                'foto_bukti' => $fotoPath,
                'status_pengambilan' => 'selesai',
            ]);

            AuditLogService::record('create', 'pengambilan_sampah', $record, null, [
                'tipe_target' => $tipeTarget,
                'target_key' => $targetKey,
                'volume_sampah' => $record->volume_sampah,
                'metode_verifikasi' => $record->metode_verifikasi,
            ], $user->id);

            return ['record' => $record->load(['petugas:id,nama_lengkap', 'tps:id,kode_tps,nama_tps', 'wajibRetribusi:id,kode,nama_lengkap,alamat'])];
        });

        if (! empty($result['duplicate'])) {
            return response()->json([
                'success' => false,
                'message' => 'Pengambilan sampah untuk target ini pada jadwal hari ini sudah tercatat.',
            ], 409);
        }

        if ($warga && $warga->user_id) {
            $this->fcm->sendToUser(
                $warga->user_id,
                FcmNotificationService::TYPE_PENGAMBILAN,
                'Sampah Rumah Anda Telah Diambil',
                "Petugas {$user->nama_lengkap} telah mencatat pengambilan sampah hari ini.",
                ['pengambilan_id' => $result['record']->id]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Pencatatan pengambilan sampah berhasil disimpan.',
            'data' => $this->pengambilanService->formatPickupRecord($result['record']),
        ], 201);
    }

    /**
     * Batch-load log pengambilan terbaru per target ID (hindari N+1).
     *
     * @param  array<int, int>  $ids
     * @return Collection<int, PengambilanSampah>
     */
    private function loadLatestLogsByColumn(string $tipeTarget, string $column, array $ids): Collection
    {
        if (empty($ids)) {
            return collect();
        }

        return PengambilanSampah::with('petugas:id,nama_lengkap')
            ->where('tipe_target', $tipeTarget)
            ->whereIn($column, $ids)
            ->orderByDesc('waktu_pengambilan')
            ->orderByDesc('id')
            ->get()
            ->unique($column)
            ->keyBy($column);
    }

    private function haversineKm(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        if (
            $lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null ||
            ($lat1 == 0.0 && $lng1 == 0.0) || ($lat2 == 0.0 && $lng2 == 0.0)
        ) {
            return null;
        }

        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = pow(sin($dLat / 2), 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * pow(sin($dLng / 2), 2);

        return round(2 * asin(sqrt($a)) * $earthRadiusKm, 2);
    }
}
