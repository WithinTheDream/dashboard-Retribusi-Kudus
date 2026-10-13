<?php

namespace Database\Seeders;

use App\Models\Tps;
use App\Models\Kecamatan;
use App\Models\Desa;
use App\Models\User;
use App\Models\PengambilanSampah;
use App\Models\WajibRetribusi;
use App\Services\TpsAssignmentService;
use Illuminate\Database\Seeder;

class TpsSeeder extends Seeder
{
    public function run(): void
    {
        $kecamatans = Kecamatan::pluck('id', 'kecamatan')->toArray();
        $desas = Desa::pluck('id', 'desa')->toArray();

        $tpsData = [
            // 1. TPA Tanjungrejo (Jekulo, Mejobo)
            [
                'kode_tps'     => 'TPS-JEC-001',
                'nama_tps'     => 'TPA Tanjungrejo (Jekulo & Mejobo)',
                'alamat'       => 'Jl. Raya Tanjungrejo, Jekulo, Kudus',
                'kecamatan_id' => $kecamatans['Jekulo'] ?? 5,
                'desa_id'      => $desas['Tanjungrejo'] ?? null,
                'latitude'     => -6.8041000,
                'longitude'    => 110.9238000,
                'kapasitas'    => 'TPA Regional (Kapasitas Utama)',
                'qr_code'      => 'QR-TPS-JEC-001',
                'status_aktif' => true,
            ],
            // 2. TPST Purwosari (Kudus Kota)
            [
                'kode_tps'     => 'TPS-KOT-001',
                'nama_tps'     => 'TPST Purwosari (Kudus Kota)',
                'alamat'       => 'Jl. Sunan Muria, Purwosari, Kota Kudus',
                'kecamatan_id' => $kecamatans['Kudus'] ?? 7,
                'desa_id'      => $desas['Purwosari'] ?? null,
                'latitude'     => -6.8092000,
                'longitude'    => 110.8354000,
                'kapasitas'    => 'TPST Kota (35 m³ / Truk Kontainer)',
                'qr_code'      => 'QR-TPS-KOT-001',
                'status_aktif' => true,
            ],
            // 3. TPS3R Loram Kulon (Jati & Undaan)
            [
                'kode_tps'     => 'TPS-JAT-001',
                'nama_tps'     => 'TPS3R Loram Kulon (Jati & Undaan)',
                'alamat'       => 'Jl. Loram Kulon No. 15, Jati, Kudus',
                'kecamatan_id' => $kecamatans['Jati'] ?? 4,
                'desa_id'      => $desas['Loram Kulon'] ?? null,
                'latitude'     => -6.8325000,
                'longitude'    => 110.8371000,
                'kapasitas'    => 'TPS3R (20 m³)',
                'qr_code'      => 'QR-TPS-JAT-001',
                'status_aktif' => true,
            ],
            // 4. TPS3R Jati Kulon (Jati & Undaan)
            [
                'kode_tps'     => 'TPS-JAT-002',
                'nama_tps'     => 'TPS3R Jati Kulon (Jati & Undaan)',
                'alamat'       => 'Jl. Raya Jati Kulon, Jati, Kudus',
                'kecamatan_id' => $kecamatans['Jati'] ?? 4,
                'desa_id'      => $desas['Jati Kulon'] ?? null,
                'latitude'     => -6.8285000,
                'longitude'    => 110.8290000,
                'kapasitas'    => 'TPS3R (20 m³)',
                'qr_code'      => 'QR-TPS-JAT-002',
                'status_aktif' => true,
            ],
            // 5. TPS3R Kedungdowo (Kaliwungu)
            [
                'kode_tps'     => 'TPS-KLW-001',
                'nama_tps'     => 'TPS3R Kedungdowo (Kaliwungu)',
                'alamat'       => 'Jl. Raya Kedungdowo, Kaliwungu, Kudus',
                'kecamatan_id' => $kecamatans['Kaliwungu'] ?? 6,
                'desa_id'      => $desas['Kedungdowo'] ?? null,
                'latitude'     => -6.8120000,
                'longitude'    => 110.8010000,
                'kapasitas'    => 'TPS3R (20 m³)',
                'qr_code'      => 'QR-TPS-KLW-001',
                'status_aktif' => true,
            ],
            // 6. TPS3R Sidorekso (Kaliwungu)
            [
                'kode_tps'     => 'TPS-KLW-002',
                'nama_tps'     => 'TPS3R Sidorekso (Kaliwungu)',
                'alamat'       => 'Jl. Sidorekso Krajan, Kaliwungu, Kudus',
                'kecamatan_id' => $kecamatans['Kaliwungu'] ?? 6,
                'desa_id'      => $desas['Sidorekso'] ?? null,
                'latitude'     => -6.7985000,
                'longitude'    => 110.7925000,
                'kapasitas'    => 'TPS3R (20 m³)',
                'qr_code'      => 'QR-TPS-KLW-002',
                'status_aktif' => true,
            ],
            // 7. TPS3R Pagar Bumi Menawan (Gebog & Bae)
            [
                'kode_tps'     => 'TPS-GBG-001',
                'nama_tps'     => 'TPS3R Pagar Bumi Menawan (Gebog & Bae)',
                'alamat'       => 'Jl. Raya Menawan Km 4, Gebog, Kudus',
                'kecamatan_id' => $kecamatans['Gebog'] ?? 3,
                'desa_id'      => $desas['Menawan'] ?? null,
                'latitude'     => -6.7450000,
                'longitude'    => 110.8250000,
                'kapasitas'    => 'TPS3R Terpadu (25 m³)',
                'qr_code'      => 'QR-TPS-GBG-001',
                'status_aktif' => true,
            ],
            // 8. TPS3R Samirejo (Dawe)
            [
                'kode_tps'     => 'TPS-DAW-001',
                'nama_tps'     => 'TPS3R Samirejo (Dawe)',
                'alamat'       => 'Jl. Dawe-Colo Km 6, Samirejo, Dawe, Kudus',
                'kecamatan_id' => $kecamatans['Dawe'] ?? 2,
                'desa_id'      => $desas['Samirejo'] ?? null,
                'latitude'     => -6.7190000,
                'longitude'    => 110.8750000,
                'kapasitas'    => 'TPS3R Dawe (20 m³)',
                'qr_code'      => 'QR-TPS-DAW-001',
                'status_aktif' => true,
            ],
        ];

        foreach ($tpsData as $data) {
            Tps::updateOrCreate(
                ['kode_tps' => $data['kode_tps']],
                $data
            );
        }

        // Nonaktifkan TPS lama yang tidak masuk dalam 8 resmi di atas jika ada
        $validKodes = array_column($tpsData, 'kode_tps');
        Tps::whereNotIn('kode_tps', $validKodes)->update(['status_aktif' => false]);

        // Auto-assign ulang seluruh Wajib Retribusi sesuai aturan pengelompokan baru
        $assignService = new TpsAssignmentService();
        $assignService->assignAllWajibRetribusi(forceReassign: true);

        // Seed contoh log pengambilan sampah hari ini oleh Petugas Demo
        $petugasUser = User::where('role', 'petugas')->first();
        if ($petugasUser) {
            $tpsKot = Tps::where('kode_tps', 'TPS-KOT-001')->first();
            $tpsGbg = Tps::where('kode_tps', 'TPS-GBG-001')->first();
            $tpsJat = Tps::where('kode_tps', 'TPS-JAT-001')->first();

            if ($tpsKot) {
                PengambilanSampah::updateOrCreate(
                    [
                        'tps_id' => $tpsKot->id,
                        'tanggal_ambil' => now()->toDateString(),
                    ],
                    [
                        'petugas_id' => $petugasUser->id,
                        'jam_ambil' => '07:30:00',
                        'status' => 'selesai',
                        'volume_sampah' => 'Penuh (1 Kontainer Truk / 100%)',
                        'catatan' => 'Pengangkutan tuntas pagi hari kawasan Kota Kudus.',
                        'metode_verifikasi' => 'qr_scan',
                    ]
                );
            }

            if ($tpsGbg) {
                PengambilanSampah::updateOrCreate(
                    [
                        'tps_id' => $tpsGbg->id,
                        'tanggal_ambil' => now()->toDateString(),
                    ],
                    [
                        'petugas_id' => $petugasUser->id,
                        'jam_ambil' => '08:45:00',
                        'status' => 'selesai',
                        'volume_sampah' => 'Sedang (Sekitar 70% Kapasitas)',
                        'catatan' => 'Pengambilan sampah rutin wilayah Bae dan Gebog.',
                        'metode_verifikasi' => 'qr_scan',
                    ]
                );
            }

            if ($tpsJat) {
                PengambilanSampah::updateOrCreate(
                    [
                        'tps_id' => $tpsJat->id,
                        'tanggal_ambil' => now()->toDateString(),
                    ],
                    [
                        'petugas_id' => $petugasUser->id,
                        'jam_ambil' => '09:20:00',
                        'status' => 'selesai',
                        'volume_sampah' => 'Penuh (100%)',
                        'catatan' => 'TPS3R Loram Kulon bersih siap tampung berikutnya.',
                        'metode_verifikasi' => 'qr_scan',
                    ]
                );
            }
        }
    }
}
