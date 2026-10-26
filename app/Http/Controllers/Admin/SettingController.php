<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SystemSetting;
use App\Models\Tps;

class SettingController extends Controller
{
    public function index()
    {
        $siklusNilai = SystemSetting::get('siklus_pengambilan_nilai', 14);
        $siklusSatuan = SystemSetting::get('siklus_pengambilan_satuan', 'hari');
        $toleransiHari = SystemSetting::get('toleransi_terlambat_hari', 3);

        $tpsList = Tps::with(['kecamatan', 'desa'])
            ->where('status_aktif', true)
            ->orderBy('nama_tps')
            ->get();

        return view('admin.pengaturan.index', compact(
            'siklusNilai',
            'siklusSatuan',
            'toleransiHari',
            'tpsList'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'siklus_pengambilan_nilai'  => ['required', 'integer', 'min:1', 'max:365'],
            'siklus_pengambilan_satuan' => ['required', 'in:hari,menit'],
            'toleransi_terlambat_hari'  => ['required', 'integer', 'min:0', 'max:60'],
            'tps_interval'              => ['nullable', 'array'],
            'tps_interval.*'            => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        SystemSetting::set('siklus_pengambilan_nilai', $validated['siklus_pengambilan_nilai'], 'integer', 'pengambilan');
        SystemSetting::set('siklus_pengambilan_satuan', $validated['siklus_pengambilan_satuan'], 'string', 'pengambilan');
        SystemSetting::set('toleransi_terlambat_hari', $validated['toleransi_terlambat_hari'], 'integer', 'pengambilan');

        // Update TPS overrides jika ada
        if ($request->has('tps_interval')) {
            foreach ($request->input('tps_interval') as $tpsId => $overrideNilai) {
                Tps::where('id', $tpsId)->update([
                    'interval_pengambilan_hari' => !empty($overrideNilai) ? (int) $overrideNilai : null,
                ]);
            }
        }

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan siklus pengambilan sampah berhasil diperbarui.');
    }
}
