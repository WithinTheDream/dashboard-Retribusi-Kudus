<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;

class AppConfigController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => [
                'nama_instansi' => SystemSetting::get(
                    'nama_instansi',
                    'Dinas Perumahan, Kawasan Permukiman dan Lingkungan Hidup (PKPLH) Kabupaten Kudus'
                ),
                'kontak_wa' => SystemSetting::get('kontak_wa', '6281234567890'),
                'kontak_wa_display' => SystemSetting::get('kontak_wa_display', '(0291) 431690 / WhatsApp Resmi'),
                'kontak_email' => SystemSetting::get('kontak_email', 'pkplh@kuduskab.go.id'),
                'alamat_kantor' => SystemSetting::get('alamat_kantor', 'Jl. Sunan Muria No. 1, Kabupaten Kudus'),
                'jam_operasional' => SystemSetting::get('jam_operasional', 'Senin – Jumat: 08:00 – 15:30 WIB'),
                'siklus_pengambilan_nilai' => SystemSetting::get('siklus_pengambilan_nilai', 14),
                'siklus_pengambilan_satuan' => SystemSetting::get('siklus_pengambilan_satuan', 'hari'),
                'midtrans_is_production' => (bool) config('services.midtrans.is_production', false),
            ],
        ]);
    }
}
