<?php

namespace App\Services;

use App\Models\Tps;
use App\Models\WajibRetribusi;
use Illuminate\Support\Collection;

/**
 * Auto-clustering Wajib Retribusi ke TPS aktif yang eligible sesuai aturan wilayah
 * (Desa sama -> Kecamatan sama) dengan perhitungan jarak terdekat Haversine.
 *
 * Prinsip keamanan data:
 * - Hanya memakai TPS berstatus aktif (`status_aktif = true`).
 * - Tidak pernah melompati batas Kecamatan secara otomatis.
 * - Tidak menimpa penugasan TPS manual yang sudah ada kecuali `$force = true`.
 * - Menangani koordinat kosong atau tidak adanya TPS aktif secara aman (return null).
 */
class TpsAssignmentService
{
    public function findEligibleTps(
        ?float $latitude,
        ?float $longitude,
        ?int $kecamatanId,
        ?int $desaId = null
    ): ?Tps {
        if (! $kecamatanId) {
            return null;
        }

        $hasCoords = $latitude !== null
            && $longitude !== null
            && ! ($latitude == 0.0 && $longitude == 0.0);

        // 1. Prioritaskan TPS aktif di Desa yang sama
        if ($desaId) {
            $desaCandidates = Tps::where('status_aktif', true)
                ->where('kecamatan_id', $kecamatanId)
                ->where('desa_id', $desaId)
                ->orderBy('id')
                ->get();

            if ($desaCandidates->isNotEmpty()) {
                return $hasCoords
                    ? $this->pickClosest($desaCandidates, $latitude, $longitude)
                    : $desaCandidates->first();
            }
        }

        // 2. Fallback: TPS aktif di Kecamatan yang sama
        $kecCandidates = Tps::where('status_aktif', true)
            ->where('kecamatan_id', $kecamatanId)
            ->orderBy('id')
            ->get();

        if ($kecCandidates->isEmpty()) {
            return null;
        }

        return $hasCoords
            ? $this->pickClosest($kecCandidates, $latitude, $longitude)
            : $kecCandidates->first();
    }

    /**
     * Tetapkan TPS otomatis untuk satu Wajib Retribusi tanpa menimpa penugasan manual
     * (kecuali `$force = true`).
     */
    public function assignForWajibRetribusi(WajibRetribusi $wr, bool $force = false): ?Tps
    {
        if (! $force && $wr->tps_id !== null) {
            return $wr->tps;
        }

        $tps = $this->findEligibleTps(
            $wr->latitude !== null ? (float) $wr->latitude : null,
            $wr->longitude !== null ? (float) $wr->longitude : null,
            $wr->kecamatan_id ? (int) $wr->kecamatan_id : null,
            $wr->desa_id ? (int) $wr->desa_id : null,
        );

        if ($tps) {
            $wr->tps_id = $tps->id;
            $wr->saveQuietly();
        }

        return $tps;
    }

    /**
     * Pilih TPS terdekat menggunakan rumus Haversine.
     * Jika tidak ada kandidat berkoordinat valid, fallback deterministik ke TPS pertama.
     */
    protected function pickClosest(Collection $candidates, float $lat, float $lng): ?Tps
    {
        $closest = null;
        $minDistance = INF;

        foreach ($candidates as $tps) {
            /** @var Tps $tps */
            $distance = $tps->hitungJarakKm($lat, $lng);
            if ($distance !== null && $distance < $minDistance) {
                $minDistance = $distance;
                $closest = $tps;
            }
        }

        return $closest ?? $candidates->first();
    }
}
