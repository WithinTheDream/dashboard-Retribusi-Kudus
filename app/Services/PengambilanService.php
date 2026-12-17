<?php

namespace App\Services;

use App\Models\PengambilanSampah;
use App\Models\Tps;
use App\Models\WajibRetribusi;
use Carbon\Carbon;

class PengambilanService
{
    public function buildStatusForWajibRetribusi(WajibRetribusi $wr): array
    {
        $intervalHari = max(1, (int) ($wr->tps?->interval_hari ?? 2));
        $lastPickup = PengambilanSampah::with('petugas')
            ->where('tipe_target', 'warga')
            ->where('wajib_retribusi_id', $wr->id)
            ->latest('waktu_pengambilan')
            ->first();

        return $this->computeCycleStatus($lastPickup, $intervalHari);
    }

    public function buildStatusForTps(Tps $tps): array
    {
        $intervalHari = max(1, (int) ($tps->interval_hari ?? 2));
        $lastPickup = PengambilanSampah::with('petugas')
            ->where('tipe_target', 'tps')
            ->where('tps_id', $tps->id)
            ->latest('waktu_pengambilan')
            ->first();

        return $this->computeCycleStatus($lastPickup, $intervalHari);
    }

    public function formatPickupRecord(PengambilanSampah $record): array
    {
        return [
            'id' => $record->id,
            'tipe_target' => $record->tipe_target,
            'tanggal_pengambilan' => $record->tanggal_pengambilan?->toDateString(),
            'waktu_pengambilan' => $record->waktu_pengambilan?->toIso8601String(),
            'volume_sampah' => $record->volume_sampah,
            'catatan' => $record->catatan,
            'metode_verifikasi' => $record->metode_verifikasi,
            'status_pengambilan' => $record->status_pengambilan,
            'foto_bukti' => $record->foto_bukti,
            'foto_bukti_url' => $record->foto_bukti ? asset('storage/'.$record->foto_bukti) : null,
            'petugas_nama' => $record->petugas?->nama_lengkap,
        ];
    }

    private function computeCycleStatus(?PengambilanSampah $lastPickup, int $intervalHari): array
    {
        if (! $lastPickup || ! $lastPickup->waktu_pengambilan) {
            return [
                'status' => 'belum_diambil',
                'sudah_diambil_hari_ini' => false,
                'harus_diambil' => true,
                'sisa_hari' => 0,
                'sisa_menit' => 0,
                'interval_hari' => $intervalHari,
                'terakhir_diambil' => null,
                'jadwal_berikutnya' => now()->toDateString(),
                'volume_sampah' => null,
                'catatan' => null,
                'petugas_nama' => null,
                'foto_bukti' => null,
                'foto_bukti_url' => null,
                'peringatan_siklus' => 'Belum pernah tercatat pengambilan sampah.',
            ];
        }

        $now = now();
        $lastTime = Carbon::parse($lastPickup->waktu_pengambilan);
        $nextTime = $lastTime->copy()->addDays($intervalHari);
        $sudahHariIni = $lastPickup->tanggal_pengambilan?->isSameDay($now) ?? $lastTime->isSameDay($now);

        $diffMinutes = $now->lt($nextTime) ? (int) $now->diffInMinutes($nextTime) : 0;
        $sisaHari = intdiv($diffMinutes, 1440);
        $sisaMenit = $diffMinutes % 1440;
        $harusDiambil = $diffMinutes === 0 && ! $sudahHariIni;

        return [
            'status' => $sudahHariIni ? 'sudah_diambil' : ($harusDiambil ? 'waktunya_ambil' : 'terjadwal'),
            'sudah_diambil_hari_ini' => $sudahHariIni,
            'harus_diambil' => $harusDiambil,
            'sisa_hari' => $sisaHari,
            'sisa_menit' => $sisaMenit,
            'interval_hari' => $intervalHari,
            'terakhir_diambil' => $lastTime->toIso8601String(),
            'jadwal_berikutnya' => $nextTime->toDateString(),
            'volume_sampah' => $lastPickup->volume_sampah,
            'catatan' => $lastPickup->catatan,
            'petugas_nama' => $lastPickup->petugas?->nama_lengkap,
            'foto_bukti' => $lastPickup->foto_bukti,
            'foto_bukti_url' => $lastPickup->foto_bukti ? asset('storage/'.$lastPickup->foto_bukti) : null,
            'peringatan_siklus' => $sudahHariIni
                ? 'Sudah diambil hari ini.'
                : ($harusDiambil ? 'Sudah masuk jadwal pengambilan berikutnya.' : "Jadwal berikutnya dalam {$sisaHari} hari."),
        ];
    }
}
