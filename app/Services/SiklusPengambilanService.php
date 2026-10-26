<?php

namespace App\Services;

use App\Models\WajibRetribusi;
use App\Models\PengambilanSampah;
use App\Models\SystemSetting;
use Carbon\Carbon;

class SiklusPengambilanService
{
    /**
     * Dapatkan konfigurasi interval untuk wajib retribusi ini.
     * Prioritas: Override TPS -> Global System Setting -> Default 14 Hari.
     */
    public function getInterval(WajibRetribusi $warga): array
    {
        $satuan = SystemSetting::get('siklus_pengambilan_satuan', 'hari'); // 'hari' atau 'menit' (demo)

        // Cek override per TPS jika ada
        if ($warga->tps && !empty($warga->tps->interval_pengambilan_hari)) {
            return [
                'nilai'       => (int) $warga->tps->interval_pengambilan_hari,
                'satuan'      => 'hari',
                'is_override' => true,
                'sumber'      => 'TPS: ' . $warga->tps->nama_tps,
            ];
        }

        $nilaiGlobal = (int) SystemSetting::get('siklus_pengambilan_nilai', 14);

        return [
            'nilai'       => $nilaiGlobal > 0 ? $nilaiGlobal : 14,
            'satuan'      => $satuan,
            'is_override' => false,
            'sumber'      => 'Pengaturan Global',
        ];
    }

    /**
     * Hitung status siklus pengambilan sampah secara dinamis.
     */
    public function hitungStatus(WajibRetribusi $warga, ?Carbon $now = null): array
    {
        $now = $now ? $now->copy() : Carbon::now();

        // Ambil riwayat pengambilan terakhir spesifik rumah warga ini
        $lastLog = PengambilanSampah::with('petugas:id,nama_lengkap')
            ->where('wajib_retribusi_id', $warga->id)
            ->orderBy('tanggal_ambil', 'desc')
            ->orderBy('jam_ambil', 'desc')
            ->first();

        $intervalInfo = $this->getInterval($warga);
        $intervalNilai = $intervalInfo['nilai'];
        $intervalSatuan = $intervalInfo['satuan'];

        // KASUS 1: Belum pernah ada pengambilan sama sekali
        if (!$lastLog) {
            return [
                'status'                => 'belum_pernah',
                'sudah_diambil'         => false,
                'label'                 => 'Belum Pernah Diambil',
                'warna'                 => 'kuning',
                'pesan'                 => 'Sampah rumah Anda belum pernah tercatat diambil oleh petugas.',
                'terakhir_diambil'      => null,
                'terakhir_diambil_teks' => 'Belum ada data',
                'jadwal_berikutnya'     => null,
                'jadwal_berikutnya_teks'=> 'Segera pada rute berikutnya',
                'sisa_hari'             => 0,
                'sisa_menit'            => 0,
                'progres_persen'        => 100,
                'interval'              => $intervalInfo,
                'pengambilan_terakhir'  => null,
            ];
        }

        // Tentukan waktu pengambilan terakhir
        $jamString = $lastLog->jam_ambil ?: '00:00:00';
        $tanggalString = $lastLog->tanggal_ambil instanceof Carbon
            ? $lastLog->tanggal_ambil->format('Y-m-d')
            : (string) $lastLog->tanggal_ambil;

        $waktuAmbil = Carbon::parse($tanggalString . ' ' . $jamString);

        // Hitung estimasi jadwal siklus berikutnya
        if ($intervalSatuan === 'menit') {
            $jadwalBerikutnya = $waktuAmbil->copy()->addMinutes($intervalNilai);
            $isMasihDalamSiklus = $now->lessThan($jadwalBerikutnya);

            $toleransiMenit = (int) SystemSetting::get('toleransi_terlambat_hari', 3) * 60;
            $batasTerlambat = $jadwalBerikutnya->copy()->addMinutes($toleransiMenit);
            $isTerlambat = $now->greaterThan($batasTerlambat);
        } else {
            $jadwalBerikutnya = $waktuAmbil->copy()->addDays($intervalNilai);
            $isMasihDalamSiklus = $now->lessThan($jadwalBerikutnya);

            $toleransiHari = (int) SystemSetting::get('toleransi_terlambat_hari', 3);
            $batasTerlambat = $jadwalBerikutnya->copy()->addDays($toleransiHari);
            $isTerlambat = $now->greaterThan($batasTerlambat);
        }

        // Progres siklus 0% - 100%
        $totalDetikSiklus = max(1, abs($jadwalBerikutnya->diffInSeconds($waktuAmbil)));
        $detikBerjalan = max(0, $waktuAmbil->diffInSeconds($now));
        $progresPersen = min(100, max(0, (int) round(($detikBerjalan / $totalDetikSiklus) * 100)));

        $sisaHariBulat = max(0, (int) ceil($now->diffInHours($jadwalBerikutnya) / 24));
        $sisaMenitBulat = max(0, (int) ceil($now->diffInSeconds($jadwalBerikutnya) / 60));

        $pengambilanTerakhirData = [
            'id'                => $lastLog->id,
            'tanggal_ambil'     => $tanggalString,
            'jam_ambil'         => $lastLog->jam_ambil,
            'volume_sampah'     => $lastLog->volume_sampah,
            'foto_bukti'        => $lastLog->foto_bukti,
            'catatan'           => $lastLog->catatan,
            'nama_petugas'      => $lastLog->petugas?->nama_lengkap ?? 'Petugas PKPLH',
            'metode_verifikasi' => $lastLog->metode_verifikasi,
        ];

        // KASUS 2: Masih dalam siklus aktif (Sudah Diambil)
        if ($isMasihDalamSiklus) {
            $sisaTeks = $intervalSatuan === 'menit'
                ? $sisaMenitBulat . ' menit lagi'
                : $sisaHariBulat . ' hari lagi';

            return [
                'status'                => 'sudah_diambil',
                'sudah_diambil'         => true,
                'label'                 => 'Sampah Sudah Diambil',
                'warna'                 => 'hijau',
                'pesan'                 => 'Sampah rumah Anda telah diangkut pada ' . $waktuAmbil->translatedFormat('d M Y, H:i') . ' WIB. Penjemputan siklus berikutnya dijadwalkan sekitar ' . $jadwalBerikutnya->translatedFormat('d M Y') . ' (' . $sisaTeks . ').',
                'terakhir_diambil'      => $waktuAmbil->toIso8601String(),
                'terakhir_diambil_teks' => $waktuAmbil->translatedFormat('d M Y, H:i') . ' WIB',
                'jadwal_berikutnya'     => $jadwalBerikutnya->toIso8601String(),
                'jadwal_berikutnya_teks'=> $jadwalBerikutnya->translatedFormat('d M Y') . ($intervalSatuan === 'menit' ? ' ' . $jadwalBerikutnya->format('H:i') : ''),
                'sisa_hari'             => $sisaHariBulat,
                'sisa_menit'            => $sisaMenitBulat,
                'progres_persen'        => $progresPersen,
                'interval'              => $intervalInfo,
                'pengambilan_terakhir'  => $pengambilanTerakhirData,
            ];
        }

        // KASUS 3: Terlambat / Melewati toleransi batas siklus
        if ($isTerlambat) {
            $lewatTeks = $intervalSatuan === 'menit'
                ? ceil($now->diffInSeconds($jadwalBerikutnya) / 60) . ' menit'
                : $now->diffInDays($jadwalBerikutnya) . ' hari';

            return [
                'status'                => 'terlambat',
                'sudah_diambil'         => false,
                'label'                 => 'Menunggu Pengambilan (Terlewat)',
                'warna'                 => 'merah',
                'pesan'                 => 'Jadwal pengambilan sampah telah lewat ' . $lewatTeks . '. Petugas memprioritaskan rute wilayah Anda.',
                'terakhir_diambil'      => $waktuAmbil->toIso8601String(),
                'terakhir_diambil_teks' => $waktuAmbil->translatedFormat('d M Y, H:i') . ' WIB',
                'jadwal_berikutnya'     => $jadwalBerikutnya->toIso8601String(),
                'jadwal_berikutnya_teks'=> $jadwalBerikutnya->translatedFormat('d M Y'),
                'sisa_hari'             => 0,
                'sisa_menit'            => 0,
                'progres_persen'        => 100,
                'interval'              => $intervalInfo,
                'pengambilan_terakhir'  => $pengambilanTerakhirData,
            ];
        }

        // KASUS 4: Siklus lama habis, sekarang saatnya penjemputan siklus baru (Menunggu)
        return [
            'status'                => 'menunggu',
            'sudah_diambil'         => false,
            'label'                 => 'Menunggu Pengambilan Siklus Berikutnya',
            'warna'                 => 'kuning',
            'pesan'                 => 'Siklus baru telah dimulai. Sampah Anda dijadwalkan diambil oleh petugas pada rute keliling terdekat.',
            'terakhir_diambil'      => $waktuAmbil->toIso8601String(),
            'terakhir_diambil_teks' => $waktuAmbil->translatedFormat('d M Y, H:i') . ' WIB',
            'jadwal_berikutnya'     => $jadwalBerikutnya->toIso8601String(),
            'jadwal_berikutnya_teks'=> $jadwalBerikutnya->translatedFormat('d M Y'),
            'sisa_hari'             => 0,
            'sisa_menit'            => 0,
            'progres_persen'        => 100,
            'interval'              => $intervalInfo,
            'pengambilan_terakhir'  => $pengambilanTerakhirData,
        ];
    }
}
