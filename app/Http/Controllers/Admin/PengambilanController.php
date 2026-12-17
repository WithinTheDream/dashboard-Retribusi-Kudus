<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengambilanSampah;
use App\Models\Tps;
use Illuminate\Http\Request;

class PengambilanController extends Controller
{
    public function index(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('pengambilan.view'), 403);

        $validated = $request->validate([
            'tanggal' => ['nullable', 'date'],
            'tipe_target' => ['nullable', 'in:warga,tps'],
            'tps_id' => ['nullable', 'exists:tps,id'],
        ]);

        $query = PengambilanSampah::with(['wajibRetribusi.desa', 'tps.desa', 'petugas'])
            ->latest('waktu_pengambilan');

        if (! empty($validated['tanggal'])) {
            $query->whereDate('tanggal_pengambilan', $validated['tanggal']);
        }
        if (! empty($validated['tipe_target'])) {
            $query->where('tipe_target', $validated['tipe_target']);
        }
        if (! empty($validated['tps_id'])) {
            $query->where('tps_id', $validated['tps_id']);
        }

        $pengambilans = $query->paginate(15)->withQueryString();
        $tpsList = Tps::orderBy('nama_tps')->get();

        return view('admin.pengambilan.index', compact('pengambilans', 'tpsList', 'validated'));
    }
}
