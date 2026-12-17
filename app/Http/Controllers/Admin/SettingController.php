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

        $namaInstansi = (string) SystemSetting::get(
            'nama_instansi',
            'Dinas Perumahan, Kawasan Permukiman dan Lingkungan Hidup (PKPLH) Kabupaten Kudus'
        );
        $kontakWa = (string) (SystemSetting::get('kontak_wa') ?? '');
        $kontakEmail = (string) (SystemSetting::get('kontak_email') ?? '');
        $alamatKantor = (string) SystemSetting::get('alamat_kantor', 'Jl. Sunan Muria No. 1, Kabupaten Kudus');
        $jamOperasional = (string) SystemSetting::get('jam_operasional', 'Senin – Jumat: 08:00 – 15:30 WIB');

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
            'namaInstansi',
            'kontakWa',
            'kontakEmail',
            'alamatKantor',
            'jamOperasional',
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
            'nama_instansi' => ['nullable', 'string', 'max:200'],
            'kontak_wa' => ['nullable', 'string', 'max:30'],
            'kontak_email' => ['nullable', 'email', 'max:120'],
            'alamat_kantor' => ['nullable', 'string', 'max:255'],
            'jam_operasional' => ['nullable', 'string', 'max:120'],
        ]);

        $normalizedWa = $this->normalizeWhatsapp($validated['kontak_wa'] ?? null);
        $normalizedEmail = isset($validated['kontak_email']) && trim($validated['kontak_email']) !== ''
            ? trim($validated['kontak_email'])
            : null;
        $namaInstansi = isset($validated['nama_instansi']) && trim($validated['nama_instansi']) !== ''
            ? trim($validated['nama_instansi'])
            : (string) SystemSetting::get(
                'nama_instansi',
                'Dinas Perumahan, Kawasan Permukiman dan Lingkungan Hidup (PKPLH) Kabupaten Kudus'
            );
        $alamatKantor = isset($validated['alamat_kantor']) && trim($validated['alamat_kantor']) !== ''
            ? trim($validated['alamat_kantor'])
            : (string) SystemSetting::get('alamat_kantor', 'Jl. Sunan Muria No. 1, Kabupaten Kudus');
        $jamOperasional = isset($validated['jam_operasional']) && trim($validated['jam_operasional']) !== ''
            ? trim($validated['jam_operasional'])
            : (string) SystemSetting::get('jam_operasional', 'Senin – Jumat: 08:00 – 15:30 WIB');

        $oldValues = [
            'siklus_pengambilan_nilai' => SystemSetting::get('siklus_pengambilan_nilai'),
            'siklus_pengambilan_satuan' => SystemSetting::get('siklus_pengambilan_satuan', 'hari'),
            'toleransi_terlambat_hari' => SystemSetting::get('toleransi_terlambat_hari', 1),
            'nama_instansi' => SystemSetting::get('nama_instansi'),
            'kontak_wa' => SystemSetting::get('kontak_wa'),
            'kontak_email' => SystemSetting::get('kontak_email'),
            'alamat_kantor' => SystemSetting::get('alamat_kantor'),
            'jam_operasional' => SystemSetting::get('jam_operasional'),
        ];

        $updatedOverrides = [];

        DB::transaction(function () use (
            $validated,
            $request,
            $normalizedWa,
            $normalizedEmail,
            $namaInstansi,
            $alamatKantor,
            $jamOperasional,
            &$updatedOverrides
        ) {
            SystemSetting::set('siklus_pengambilan_nilai', $validated['siklus_pengambilan_nilai'], 'integer', 'pengambilan');
            SystemSetting::set('siklus_pengambilan_satuan', $validated['siklus_pengambilan_satuan'], 'string', 'pengambilan');
            SystemSetting::set('toleransi_terlambat_hari', $validated['toleransi_terlambat_hari'], 'integer', 'pengambilan');

            // Hanya perbarui kontak jika field ikut dikirim dari form (backward-compatible dengan test Tahap 1)
            if ($request->hasAny(['nama_instansi', 'kontak_wa', 'kontak_email', 'alamat_kantor', 'jam_operasional'])) {
                SystemSetting::set('nama_instansi', $namaInstansi, 'string', 'kontak');
                SystemSetting::set('kontak_wa', $normalizedWa ?? '', 'string', 'kontak');
                SystemSetting::set('kontak_email', $normalizedEmail ?? '', 'string', 'kontak');
                SystemSetting::set('alamat_kantor', $alamatKantor, 'string', 'kontak');
                SystemSetting::set('jam_operasional', $jamOperasional, 'string', 'kontak');
            }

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
            'nama_instansi' => $namaInstansi,
            'kontak_wa' => $normalizedWa,
            'kontak_email' => $normalizedEmail,
            'alamat_kantor' => $alamatKantor,
            'jam_operasional' => $jamOperasional,
        ]);

        return redirect()
            ->route('admin.pengaturan.index')
            ->with('success', 'Pengaturan sistem, siklus pengambilan, dan kontak Help Center berhasil disimpan.');
    }

    private function normalizeWhatsapp(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits;
    }
}
