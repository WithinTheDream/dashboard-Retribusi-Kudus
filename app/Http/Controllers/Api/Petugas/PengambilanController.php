<?php

namespace App\Http\Controllers\Api\Petugas;

use App\Http\Controllers\Controller;
use App\Models\PengambilanSampah;
use App\Models\Tps;
use App\Models\WajibRetribusi;
use App\Services\AuditLogService;
use App\Services\FcmNotificationService;
use App\Services\PengambilanService;
use App\Services\WilayahAccessService;
use Illuminate\Http\Request;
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
            ->withCount(['wajibRetribusis' => fn ($q) => $q->where('status_aktif', true)])
            ->where('status_aktif', true);

        WilayahAccessService::applyToTpsQuery($query, $assignments);

        $tpsList = $query->orderBy('nama_tps')->get()->map(function (Tps $tps) {
            $status = $this->pengambilanService->buildStatusForTps($tps);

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
                'latitude' => $tps->latitude,
                'longitude' => $tps->longitude,
                'kapasitas' => $tps->kapasitas,
                'jadwal_hari' => $tps->jadwal_hari,
                'interval_hari' => $tps->interval_hari,
                'jumlah_warga' => $tps->wajib_retribusis_count,
                'status_pengambilan' => $status,
                'sudah_diambil_hari_ini' => $status['sudah_diambil_hari_ini'],
            ];
        })->values();

        return response()->json([
            'success' => true,
            'has_assignment' => true,
            'data' => $tpsList,
        ]);
    }

    public function ruteWarga(Request $request)
    {
        $validated = $request->validate([
            'tps_id' => ['nullable', 'integer', 'exists:tps,id'],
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
            $tps = Tps::findOrFail($validated['tps_id']);
            if (! WilayahAccessService::canAccessTps($user, $tps)) {
                return response()->json([
                    'success' => false,
                    'message' => 'TPS tersebut berada di luar wilayah penugasan Anda.',
                ], 403);
            }
            $query->where('tps_id', $tps->id);
        }

        $wargaList = $query->orderBy('nama_lengkap')->get()->map(function (WajibRetribusi $wr) {
            $status = $this->pengambilanService->buildStatusForWajibRetribusi($wr);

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
                'status_pengambilan' => $status,
                'sudah_diambil_hari_ini' => $status['sudah_diambil_hari_ini'],
            ];
        })->values();

        return response()->json([
            'success' => true,
            'has_assignment' => true,
            'data' => $wargaList,
        ]);
    }

    public function scanQr(Request $request)
    {
        $validated = $request->validate([
            'qr_code' => ['required', 'string', 'max:100'],
        ]);

        $user = $request->user();
        $code = trim($validated['qr_code']);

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

            return response()->json([
                'success' => true,
                'target' => 'warga',
                'data' => [
                    'warga' => [
                        'id' => $wr->id,
                        'kode' => $wr->kode,
                        'qr_code' => $wr->qr_code,
                        'nama_lengkap' => $wr->nama_lengkap,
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
            ], $user->id);

            return ['record' => $record->load('petugas')];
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
}
