<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JenisRetribusi;
use App\Models\Kecamatan;
use App\Models\Desa;
use App\Models\Tps;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    public function jenisRetribusi()
    {
        $data = JenisRetribusi::all();
        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function kecamatan()
    {
        $data = Kecamatan::all();
        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function desa($kecamatanId)
    {
        $data = Desa::where('kec_id', $kecamatanId)->get();
        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function tps(Request $request)
    {
        $query = Tps::with(['kecamatan', 'desa'])
            ->where('status_aktif', true);

        if ($request->filled('kecamatan_id')) {
            $query->where('kecamatan_id', $request->kecamatan_id);
        }

        if ($request->filled('desa_id')) {
            $query->where('desa_id', $request->desa_id);
        }

        $data = $query->get()->map(function ($tps) {
            return [
                'id'         => $tps->id,
                'kode_tps'   => $tps->kode_tps,
                'nama_tps'   => $tps->nama_tps,
                'alamat'     => $tps->alamat,
                'kapasitas'  => $tps->kapasitas,
                'latitude'   => $tps->latitude,
                'longitude'  => $tps->longitude,
                'kecamatan'  => $tps->kecamatan?->kecamatan,
                'desa'       => $tps->desa?->desa,
                'qr_code'    => $tps->qr_code,
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }
}
