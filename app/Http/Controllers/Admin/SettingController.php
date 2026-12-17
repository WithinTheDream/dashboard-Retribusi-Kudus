<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\Tps;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index()
    {
        abort_if(! auth()->user()->hasPermission('pengaturan.view'), 403);

        $siklusNilai = (int) SystemSetting::get('siklus_pengambilan_nilai', 2);
        $siklusSatuan = (string) SystemSetting::get('siklus_pengambilan_satuan', 'hari');
        $toleransiHari = (int) SystemSetting::get('toleransi_terlambat_hari', 1);
        $hasGlobalSiklus = SystemSetting::has('siklus_pengambilan_nilai');

        $tpsList = Tps::with(['kecamatan', 'desa'])
            ->where('status_aktif', true)
            ->orderBy('nama_tps')
            ->get();

        $canUpdate = auth()->user()->hasPermission('pengaturan.update');

        return view('admin.pengaturan.index', compact(
            'siklusNilai',
            'siklusSatuan',
            'toleransiHari',
            'hasGlobalSiklus',
            'tpsList',
            'canUpdate',
        ));
    }

    public function update(Request $request)
    {
        abort_if(! auth()->user()->hasPermission('pengaturan.update'), 403);

        $validated = $request->validate([
            'siklus_pengambilan_nilai' => ['required', 'integer', 'min:1', 'max:365'],
            'siklus_pengambilan_satuan' => ['required', 'in:hari,menit'],
            'toleransi_terlambat_hari' => ['required', 'integer', 'min:0', 'max:60'],
            'tps_override' => ['nullable', 'array'],
            'tps_override.*' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $oldValues = [
            'siklus_pengambilan_nilai' => SystemSetting::get('siklus_pengambilan_nilai'),
            'siklus_pengambilan_satuan' => SystemSetting::get('siklus_pengambilan_satuan', 'hari'),
            'toleransi_terlambat_hari' => SystemSetting::get('toleransi_terlambat_hari', 1),
        ];

        $updatedOverrides = [];

        DB::transaction(function () use ($validated, &$updatedOverrides) {
            SystemSetting::set('siklus_pengambilan_nilai', $validated['siklus_pengambilan_nilai'], 'integer', 'pengambilan');
            SystemSetting::set('siklus_pengambilan_satuan', $validated['siklus_pengambilan_satuan'], 'string', 'pengambilan');
            SystemSetting::set('toleransi_terlambat_hari', $validated['toleransi_terlambat_hari'], 'integer', 'pengambilan');

            if (! empty($validated['tps_override']) && is_array($validated['tps_override'])) {
                foreach ($validated['tps_override'] as $tpsId => $overrideVal) {
                    $tps = Tps::find((int) $tpsId);
                    if (! $tps) {
                        continue;
                    }
                    $normalized = ($overrideVal !== null && $overrideVal !== '') ? (int) $overrideVal : null;
                    if ($tps->interval_override_hari !== $normalized) {
                        $tps->interval_override_hari = $normalized;
                        $tps->save();
                        $updatedOverrides[$tps->kode_tps] = $normalized;
                    }
                }
            }
        });

        AuditLogService::record('update', 'pengaturan_siklus', null, $oldValues, [
            'siklus_pengambilan_nilai' => (int) $validated['siklus_pengambilan_nilai'],
            'siklus_pengambilan_satuan' => $validated['siklus_pengambilan_satuan'],
            'toleransi_terlambat_hari' => (int) $validated['toleransi_terlambat_hari'],
            'tps_override_changes' => $updatedOverrides,
        ]);

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan siklus pengambilan sampah berhasil disimpan.');
    }
}
