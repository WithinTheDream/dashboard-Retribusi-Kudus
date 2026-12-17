<?php

namespace App\Http\Controllers\Api\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Tagihan;
use App\Services\WilayahAccessService;
use Illuminate\Http\Request;

class TagihanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $penugasans = WilayahAccessService::getAssignments($user, WilayahAccessService::TIPE_PENAGIHAN);

        if ($penugasans->isEmpty()) {
            return response()->json([
                'success' => true,
                'has_assignment' => false,
                'message' => 'Akun Anda belum memiliki penugasan wilayah penagihan. Silakan hubungi Admin Dinas.',
                'wilayah' => null,
                'wilayah_list' => [],
                'data' => [],
            ]);
        }

        $primaryPenugasan = $penugasans->first();
        $wilayahInfo = [
            'kecamatan_id' => $primaryPenugasan->kecamatan_id,
            'nama_kecamatan' => $primaryPenugasan->kecamatan?->kecamatan ?? 'Kudus',
            'desa_id' => $primaryPenugasan->desa_id,
            'nama_desa' => $primaryPenugasan->desa?->desa,
            'rw' => $primaryPenugasan->rw,
            'tipe_penugasan' => $primaryPenugasan->tipe_penugasan,
        ];

        $wilayahList = $penugasans->map(fn ($p) => [
            'kecamatan_id' => $p->kecamatan_id,
            'nama_kecamatan' => $p->kecamatan?->kecamatan,
            'desa_id' => $p->desa_id,
            'nama_desa' => $p->desa?->desa,
            'rw' => $p->rw,
            'tipe_penugasan' => $p->tipe_penugasan,
        ])->values();

        $tagihans = Tagihan::with([
            'wajibRetribusi.desa',
            'wajibRetribusi.kecamatan',
            'wajibRetribusi.jenisRetribusi',
        ])
            ->where('status', 'belum_bayar')
            ->whereHas('wajibRetribusi', function ($query) use ($penugasans) {
                $query->where('status_aktif', true);
                WilayahAccessService::applyToWajibRetribusiQuery($query, $penugasans);
            })
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        return response()->json([
            'success' => true,
            'has_assignment' => true,
            'wilayah' => $wilayahInfo,
            'wilayah_list' => $wilayahList,
            'data' => $tagihans,
        ]);
    }
}
