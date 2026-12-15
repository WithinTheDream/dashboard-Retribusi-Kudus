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

        $namaInstansi = SystemSetting::get(
            'nama_instansi',
            'Dinas Perumahan, Kawasan Permukiman dan Lingkungan Hidup (PKPLH) Kabupaten Kudus'
        );
        $kontakWa = SystemSetting::get('kontak_wa', '6281234567890');
        $kontakEmail = SystemSetting::get('kontak_email', 'pkplh@kuduskab.go.id');
        $alamatKantor = SystemSetting::get('alamat_kantor', 'Jl. Sunan Muria No. 1, Kabupaten Kudus');
        $jamOperasional = SystemSetting::get('jam_operasional', 'Senin – Jumat: 08:00 – 15:30 WIB');

        $tpsList = Tps::with(['kecamatan', 'desa'])
            ->where('status_aktif', true)
            ->orderBy('nama_tps')
            ->get();

        return view('admin.pengaturan.index', compact(
            'siklusNilai',
            'siklusSatuan',
            'toleransiHari',
            'namaInstansi',
            'kontakWa',
            'kontakEmail',
            'alamatKantor',
            'jamOperasional',
            'tpsList'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'siklus_pengambilan_nilai'  => ['required', 'integer', 'min:1', 'max:365'],
            'siklus_pengambilan_satuan' => ['required', 'in:hari,menit'],
            'toleransi_terlambat_hari'  => ['required', 'integer', 'min:0', 'max:60'],
            'nama_instansi'             => ['nullable', 'string', 'max:255'],
            'kontak_wa'                 => ['nullable', 'string', 'max:30'],
            'kontak_email'              => ['nullable', 'email', 'max:150'],
            'alamat_kantor'             => ['nullable', 'string', 'max:255'],
            'jam_operasional'           => ['nullable', 'string', 'max:150'],
            'tps_interval'              => ['nullable', 'array'],
            'tps_interval.*'            => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        SystemSetting::set('siklus_pengambilan_nilai', $validated['siklus_pengambilan_nilai'], 'integer', 'pengambilan');
        SystemSetting::set('siklus_pengambilan_satuan', $validated['siklus_pengambilan_satuan'], 'string', 'pengambilan');
        SystemSetting::set('toleransi_terlambat_hari', $validated['toleransi_terlambat_hari'], 'integer', 'pengambilan');

        if ($request->filled('nama_instansi')) {
            SystemSetting::set('nama_instansi', $validated['nama_instansi'], 'string', 'kontak');
        }
        if ($request->filled('kontak_wa')) {
            $cleanWa = preg_replace('/[^0-9]/', '', $validated['kontak_wa']);
            if (str_starts_with($cleanWa, '0')) {
                $cleanWa = '62' . substr($cleanWa, 1);
            }
            SystemSetting::set('kontak_wa', $cleanWa, 'string', 'kontak');
            SystemSetting::set('kontak_wa_display', '+' . $cleanWa, 'string', 'kontak');
        }
        if ($request->filled('kontak_email')) {
            SystemSetting::set('kontak_email', $validated['kontak_email'], 'string', 'kontak');
        }
        if ($request->filled('alamat_kantor')) {
            SystemSetting::set('alamat_kantor', $validated['alamat_kantor'], 'string', 'kontak');
        }
        if ($request->filled('jam_operasional')) {
            SystemSetting::set('jam_operasional', $validated['jam_operasional'], 'string', 'kontak');
        }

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
            ->with('success', 'Pengaturan sistem & layanan publik berhasil diperbarui.');
    }
}
