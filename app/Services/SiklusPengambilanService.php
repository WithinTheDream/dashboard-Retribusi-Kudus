<?php

namespace App\Services;

use App\Models\PengambilanSampah;
use App\Models\SystemSetting;
use App\Models\Tps;
use App\Models\WajibRetribusi;
use Carbon\Carbon;

/**
 * Menghitung status siklus pengambilan sampah 4 tingkat (`terlambat`, `belum_pernah`,
 * `menunggu`, `sudah_diambil`) serta prioritas kunjungan rute petugas.
 *
 * ATURAN PRIORITAS SIKLUS EKSPLISIT:
 * 1. Jika pengaturan global `siklus_pengambilan_satuan === 'menit'` (mode simulasi/QA),
 *    selalu gunakan `siklus_pengambilan_nilai` menit (sumber: `global_menit`).
 * 2. Jika satuan global `'hari'` (operasional normal):
 *    a. Prioritas 1: `$tps->interval_override_hari` jika diisi (> 0) -> sumber `tps_override`.
 *    b. Prioritas 2: `system_settings.siklus_pengambilan_nilai` jika pernah dikonfigurasi (> 0) -> sumber `global`.
 *    c. Prioritas 3 (fallback): `$tps->interval_hari` (> 0) atau default `2` hari -> sumber `tps_default`.
 */
class SiklusPengambilanService
{
    public const STATUS_TERLAMBAT = 'terlambat';

    public const STATUS_BELUM_PERNAH = 'belum_pernah';

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_SUDAH_DIAMBIL = 'sudah_diambil';

    public const PRIORITY_MAP = [
        self::STATUS_TERLAMBAT => 1,
        self::STATUS_BELUM_PERNAH => 2,
        self::STATUS_MENUNGGU => 3,
        self::STATUS_SUDAH_DIAMBIL => 4,
    ];

    /**
     * @return array{nilai: int, satuan: string, sumber: string, toleransi_terlambat_hari: int}
     */
    public function resolveInterval(?Tps $tps = null): array
    {
        $satuan = (string) SystemSetting::get('siklus_pengambilan_satuan', 'hari');
        if (! in_array($satuan, ['hari', 'menit'], true)) {
            $satuan = 'hari';
        }

        $toleransiHari = max(0, (int) SystemSetting::get('toleransi_terlambat_hari', 1));
        $hasGlobalNilai = SystemSetting::has('siklus_pengambilan_nilai');
        $globalNilai = $hasGlobalNilai ? (int) SystemSetting::get('siklus_pengambilan_nilai', 2) : null;

        // Prioritas 0: Mode simulasi menit selalu memakai pengaturan global
        if ($satuan === 'menit') {
            return [
                'nilai' => max(1, (int) ($globalNilai ?? 2)),
                'satuan' => 'menit',
                'sumber' => 'global_menit',
                'toleransi_terlambat_hari' => $toleransiHari,
            ];
        }

        // Prioritas 1: Override eksplisit per TPS
        if ($tps && $tps->interval_override_hari !== null && (int) $tps->interval_override_hari > 0) {
            return [
                'nilai' => (int) $tps->interval_override_hari,
                'satuan' => 'hari',
                'sumber' => 'tps_override',
                'toleransi_terlambat_hari' => $toleransiHari,
            ];
        }

        // Prioritas 2: Pengaturan global pada system_settings
        if ($hasGlobalNilai && $globalNilai !== null && $globalNilai > 0) {
            return [
                'nilai' => $globalNilai,
                'satuan' => 'hari',
                'sumber' => 'global',
                'toleransi_terlambat_hari' => $toleransiHari,
            ];
        }

        // Prioritas 3: Fallback ke interval_hari bawaan TPS atau default 2 hari
        return [
            'nilai' => max(1, (int) ($tps?->interval_hari ?? 2)),
            'satuan' => 'hari',
            'sumber' => 'tps_default',
            'toleransi_terlambat_hari' => $toleransiHari,
        ];
    }

    public function hitungStatusWarga(WajibRetribusi $wr): array
    {
        $lastLog = PengambilanSampah::with('petugas:id,nama_lengkap')
            ->where('tipe_target', 'warga')
            ->where('wajib_retribusi_id', $wr->id)
            ->latest('waktu_pengambilan')
            ->first();

        return $this->hitungStatusDariLog($lastLog, $wr->tps);
    }

    public function hitungStatusTps(Tps $tps): array
    {
        $lastLog = PengambilanSampah::with('petugas:id,nama_lengkap')
            ->where('tipe_target', 'tps')
            ->where('tps_id', $tps->id)
            ->latest('waktu_pengambilan')
            ->first();

        return $this->hitungStatusDariLog($lastLog, $tps);
    }

    public function hitungStatusDariLog(?PengambilanSampah $lastLog, ?Tps $tps = null, ?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy();
        $interval = $this->resolveInterval($tps);
        $intervalNilai = $interval['nilai'];
        $intervalSatuan = $interval['satuan'];
        $toleransiHari = $interval['toleransi_terlambat_hari'];

        if (! $lastLog || ! $lastLog->waktu_pengambilan) {
            return [
                'status' => self::STATUS_BELUM_PERNAH,
                'prioritas' => self::PRIORITY_MAP[self::STATUS_BELUM_PERNAH],
                'sudah_diambil' => false,
                'sudah_diambil_hari_ini' => false,
                'harus_diambil' => true,
                'label' => 'Belum Pernah Diambil',
                'warna' => 'abu',
                'pesan' => 'Belum pernah tercatat pengambilan sampah. Dijadwalkan untuk kunjungan berikutnya.',
                'terakhir_diambil' => null,
                'terakhir_diambil_teks' => 'Belum pernah',
                'jadwal_berikutnya' => $now->toDateString(),
                'jadwal_berikutnya_teks' => 'Segera',
                'sisa_hari' => 0,
                'sisa_menit' => 0,
                'progres_persen' => 0,
                'interval_hari' => $intervalSatuan === 'hari' ? $intervalNilai : 1,
                'interval' => $interval,
                'volume_sampah' => null,
                'catatan' => null,
                'petugas_nama' => null,
                'foto_bukti' => null,
                'foto_bukti_url' => null,
                'peringatan_siklus' => 'Belum pernah tercatat pengambilan sampah.',
                'pengambilan_terakhir' => null,
            ];
        }

        $waktuAmbil = Carbon::parse($lastLog->waktu_pengambilan);
        $sudahHariIni = $lastLog->tanggal_pengambilan?->isSameDay($now) ?? $waktuAmbil->isSameDay($now);

        $jadwalBerikutnya = $intervalSatuan === 'menit'
            ? $waktuAmbil->copy()->addMinutes($intervalNilai)
            : $waktuAmbil->copy()->addDays($intervalNilai);

        $batasTerlambat = $intervalSatuan === 'menit'
            ? $jadwalBerikutnya->copy()->addMinutes(max(1, $toleransiHari))
            : $jadwalBerikutnya->copy()->addDays($toleransiHari);

        $totalDetikSiklus = max(1, $waktuAmbil->diffInSeconds($jadwalBerikutnya, false));
        $elapsedDetik = max(0, $waktuAmbil->diffInSeconds($now, false));
        $progresPersen = (int) min(100, round(($elapsedDetik / $totalDetikSiklus) * 100));

        $masihDalamSiklus = $now->lt($jadwalBerikutnya) || ($intervalSatuan === 'hari' && $sudahHariIni);
        $isTerlambat = ! $masihDalamSiklus && $now->gte($batasTerlambat);

        $diffMenitSisa = $now->lt($jadwalBerikutnya) ? (int) ceil($now->diffInSeconds($jadwalBerikutnya) / 60) : 0;
        $sisaHari = intdiv($diffMenitSisa, 1440);
        $sisaMenit = $intervalSatuan === 'menit' ? $diffMenitSisa : ($diffMenitSisa % 1440);

        $fotoUrl = $lastLog->foto_bukti ? asset('storage/'.$lastLog->foto_bukti) : null;
        $pengambilanTerakhir = [
            'id' => $lastLog->id,
            'tanggal_pengambilan' => $lastLog->tanggal_pengambilan?->toDateString(),
            'waktu_pengambilan' => $waktuAmbil->toIso8601String(),
            'jam_ambil' => $waktuAmbil->format('H:i'),
            'volume_sampah' => $lastLog->volume_sampah,
            'catatan' => $lastLog->catatan,
            'metode_verifikasi' => $lastLog->metode_verifikasi,
            'petugas_nama' => $lastLog->petugas?->nama_lengkap ?? 'Petugas PKPLH',
            'nama_petugas' => $lastLog->petugas?->nama_lengkap ?? 'Petugas PKPLH',
            'foto_bukti' => $lastLog->foto_bukti,
            'foto_bukti_url' => $fotoUrl,
        ];

        $terakhirTeks = $waktuAmbil->format('d M Y, H:i').' WIB';
        $jadwalTeks = $intervalSatuan === 'menit'
            ? $jadwalBerikutnya->format('d M Y, H:i').' WIB'
            : $jadwalBerikutnya->format('d M Y');

        if ($masihDalamSiklus) {
            $sisaTeks = $intervalSatuan === 'menit'
                ? "{$diffMenitSisa} menit lagi"
                : ($sisaHari > 0 ? "{$sisaHari} hari lagi" : 'hari ini');

            return [
                'status' => self::STATUS_SUDAH_DIAMBIL,
                'prioritas' => self::PRIORITY_MAP[self::STATUS_SUDAH_DIAMBIL],
                'sudah_diambil' => true,
                'sudah_diambil_hari_ini' => $sudahHariIni,
                'harus_diambil' => false,
                'label' => 'Sudah Diambil',
                'warna' => 'hijau',
                'pesan' => "Sampah telah diangkut pada {$terakhirTeks}. Jadwal siklus berikutnya {$jadwalTeks} ({$sisaTeks}).",
                'terakhir_diambil' => $waktuAmbil->toIso8601String(),
                'terakhir_diambil_teks' => $terakhirTeks,
                'jadwal_berikutnya' => $jadwalBerikutnya->toDateString(),
                'jadwal_berikutnya_teks' => $jadwalTeks,
                'sisa_hari' => $sisaHari,
                'sisa_menit' => $sisaMenit,
                'progres_persen' => $progresPersen,
                'interval_hari' => $intervalSatuan === 'hari' ? $intervalNilai : 1,
                'interval' => $interval,
                'volume_sampah' => $lastLog->volume_sampah,
                'catatan' => $lastLog->catatan,
                'petugas_nama' => $lastLog->petugas?->nama_lengkap,
                'foto_bukti' => $lastLog->foto_bukti,
                'foto_bukti_url' => $fotoUrl,
                'peringatan_siklus' => $sudahHariIni
                    ? 'Sudah diambil hari ini.'
                    : "Sudah diambil dalam siklus berjalan (jadwal berikutnya {$sisaTeks}).",
                'pengambilan_terakhir' => $pengambilanTerakhir,
            ];
        }

        if ($isTerlambat) {
            $lewatHari = max(1, (int) $jadwalBerikutnya->diffInDays($now));
            $lewatTeks = $intervalSatuan === 'menit'
                ? max(1, (int) ceil($jadwalBerikutnya->diffInSeconds($now) / 60)).' menit'
                : "{$lewatHari} hari";

            return [
                'status' => self::STATUS_TERLAMBAT,
                'prioritas' => self::PRIORITY_MAP[self::STATUS_TERLAMBAT],
                'sudah_diambil' => false,
                'sudah_diambil_hari_ini' => false,
                'harus_diambil' => true,
                'label' => 'Terlambat Diambil',
                'warna' => 'merah',
                'pesan' => "Jadwal pengambilan telah lewat {$lewatTeks}. Diprioritaskan pada rute petugas.",
                'terakhir_diambil' => $waktuAmbil->toIso8601String(),
                'terakhir_diambil_teks' => $terakhirTeks,
                'jadwal_berikutnya' => $jadwalBerikutnya->toDateString(),
                'jadwal_berikutnya_teks' => $jadwalTeks,
                'sisa_hari' => 0,
                'sisa_menit' => 0,
                'progres_persen' => 100,
                'interval_hari' => $intervalSatuan === 'hari' ? $intervalNilai : 1,
                'interval' => $interval,
                'volume_sampah' => $lastLog->volume_sampah,
                'catatan' => $lastLog->catatan,
                'petugas_nama' => $lastLog->petugas?->nama_lengkap,
                'foto_bukti' => $lastLog->foto_bukti,
                'foto_bukti_url' => $fotoUrl,
                'peringatan_siklus' => "Terlambat {$lewatTeks} dari jadwal siklus.",
                'pengambilan_terakhir' => $pengambilanTerakhir,
            ];
        }

        return [
            'status' => self::STATUS_MENUNGGU,
            'prioritas' => self::PRIORITY_MAP[self::STATUS_MENUNGGU],
            'sudah_diambil' => false,
            'sudah_diambil_hari_ini' => false,
            'harus_diambil' => true,
            'label' => 'Menunggu Pengambilan',
            'warna' => 'kuning',
            'pesan' => 'Sudah masuk jadwal siklus pengambilan berikutnya.',
            'terakhir_diambil' => $waktuAmbil->toIso8601String(),
            'terakhir_diambil_teks' => $terakhirTeks,
            'jadwal_berikutnya' => $jadwalBerikutnya->toDateString(),
            'jadwal_berikutnya_teks' => $jadwalTeks,
            'sisa_hari' => 0,
            'sisa_menit' => 0,
            'progres_persen' => 100,
            'interval_hari' => $intervalSatuan === 'hari' ? $intervalNilai : 1,
            'interval' => $interval,
            'volume_sampah' => $lastLog->volume_sampah,
            'catatan' => $lastLog->catatan,
            'petugas_nama' => $lastLog->petugas?->nama_lengkap,
            'foto_bukti' => $lastLog->foto_bukti,
            'foto_bukti_url' => $fotoUrl,
            'peringatan_siklus' => 'Sudah masuk jadwal pengambilan berikutnya.',
            'pengambilan_terakhir' => $pengambilanTerakhir,
        ];
    }
}
