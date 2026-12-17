<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;

class AppConfigController extends Controller
{
    public function index()
    {
        $kontakWa = trim((string) SystemSetting::get('kontak_wa', ''));
        $kontakWaDisplay = trim((string) SystemSetting::get('kontak_wa_display', ''));
        $kontakEmail = trim((string) SystemSetting::get('kontak_email', ''));

        return response()->json([
            'success' => true,
            'data' => [
                'nama_instansi' => (string) SystemSetting::get(
                    'nama_instansi',
                    'Dinas Perumahan, Kawasan Permukiman dan Lingkungan Hidup (PKPLH) Kabupaten Kudus'
                ),
                // Jangan kembalikan nomor WA atau email dummy apabila admin belum mengonfigurasinya
                'kontak_wa' => $kontakWa !== '' ? $kontakWa : null,
                'kontak_wa_display' => $kontakWaDisplay !== '' ? $kontakWaDisplay : ($kontakWa !== '' ? '+'.$kontakWa : null),
                'kontak_email' => $kontakEmail !== '' ? $kontakEmail : null,
                'alamat_kantor' => (string) SystemSetting::get('alamat_kantor', ''),
                'jam_operasional' => (string) SystemSetting::get('jam_operasional', ''),
                'siklus_pengambilan_nilai' => (int) SystemSetting::get('siklus_pengambilan_nilai', 2),
                'siklus_pengambilan_satuan' => (string) SystemSetting::get('siklus_pengambilan_satuan', 'hari'),
                'midtrans_is_production' => (bool) config('services.midtrans.is_production', false),
            ],
        ]);
    }
}
