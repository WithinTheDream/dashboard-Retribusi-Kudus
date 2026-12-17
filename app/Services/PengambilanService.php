<?php

namespace App\Services;

use App\Models\PengambilanSampah;
use App\Models\Tps;
use App\Models\WajibRetribusi;

class PengambilanService
{
    public function __construct(
        private readonly SiklusPengambilanService $siklusService,
    ) {}

    public function buildStatusForWajibRetribusi(WajibRetribusi $wr): array
    {
        return $this->siklusService->hitungStatusWarga($wr);
    }

    public function buildStatusForTps(Tps $tps): array
    {
        return $this->siklusService->hitungStatusTps($tps);
    }

    public function buildStatusFromLog(?PengambilanSampah $lastPickup, ?Tps $tps = null): array
    {
        return $this->siklusService->hitungStatusDariLog($lastPickup, $tps);
    }

    public function formatPickupRecord(PengambilanSampah $record): array
    {
        $waktu = $record->waktu_pengambilan;

        return [
            'id' => $record->id,
            'tipe_target' => $record->tipe_target,
            'wajib_retribusi_id' => $record->wajib_retribusi_id,
            'tps_id' => $record->tps_id,
            'tanggal_pengambilan' => $record->tanggal_pengambilan?->toDateString(),
            'tanggal_ambil' => $record->tanggal_pengambilan?->toDateString(),
            'waktu_pengambilan' => $waktu?->toIso8601String(),
            'jam_ambil' => $waktu?->format('H:i'),
            'volume_sampah' => $record->volume_sampah,
            'catatan' => $record->catatan,
            'metode_verifikasi' => $record->metode_verifikasi,
            'status_pengambilan' => $record->status_pengambilan,
            'foto_bukti' => $record->foto_bukti,
            'foto_bukti_url' => $record->foto_bukti ? asset('storage/'.$record->foto_bukti) : null,
            'petugas_nama' => $record->petugas?->nama_lengkap,
            'nama_petugas' => $record->petugas?->nama_lengkap,
            'warga' => $record->relationLoaded('wajibRetribusi') && $record->wajibRetribusi ? [
                'id' => $record->wajibRetribusi->id,
                'kode' => $record->wajibRetribusi->kode,
                'nama_lengkap' => $record->wajibRetribusi->nama_lengkap,
                'alamat' => $record->wajibRetribusi->alamat,
            ] : null,
            'tps' => $record->relationLoaded('tps') && $record->tps ? [
                'id' => $record->tps->id,
                'kode_tps' => $record->tps->kode_tps,
                'nama_tps' => $record->tps->nama_tps,
            ] : null,
        ];
    }
}
