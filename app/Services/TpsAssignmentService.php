<?php

namespace App\Services;

use App\Models\Tps;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\WajibRetribusi;
use App\Models\PengajuanWajibRetribusi;
use Illuminate\Support\Collection;

class TpsAssignmentService
{
    /**
     * Mencari TPS terdekat sesuai pengelompokan wilayah geografis resmi Kabupaten Kudus:
     * 1. Jekulo & Mejobo -> TPA Tanjungrejo (TPS-JEC-001)
     * 2. Kudus (Kota) -> TPST Purwosari (TPS-KOT-001)
     * 3. Jati & Undaan -> TPS3R Loram Kulon (TPS-JAT-001) & TPS3R Jati Kulon (TPS-JAT-002)
     * 4. Kaliwungu -> TPS3R Kedungdowo (TPS-KLW-001) & TPS3R Sidorekso (TPS-KLW-002)
     * 5. Gebog & Bae -> TPS3R Pagar Bumi Menawan (TPS-GBG-001)
     * 6. Dawe -> TPS3R Samirejo (TPS-DAW-001)
     */
    public function findClosestTps($lat, $long, ?int $kecamatanId = null, ?int $desaId = null): ?Tps
    {
        $kecamatanName = null;
        if (!empty($kecamatanId)) {
            $kecamatanName = Kecamatan::find($kecamatanId)?->kecamatan;
        }

        $desaName = null;
        if (!empty($desaId)) {
            $desaName = Desa::find($desaId)?->desa;
        }

        $hasCoords = !is_null($lat) && !is_null($long) && is_numeric($lat) && is_numeric($long);
        $latFloat = $hasCoords ? (float) $lat : null;
        $longFloat = $hasCoords ? (float) $long : null;

        // 1. Cluster Jekulo & Mejobo -> TPA Tanjungrejo (TPS-JEC-001)
        if ($kecamatanName && in_array(strtolower($kecamatanName), ['jekulo', 'mejobo'])) {
            $tps = Tps::where('kode_tps', 'TPS-JEC-001')->where('status_aktif', true)->first();
            if ($tps) return $tps;
        }

        // 2. Cluster Kudus Kota -> TPST Purwosari (TPS-KOT-001)
        if ($kecamatanName && in_array(strtolower($kecamatanName), ['kudus', 'kota', 'kudus kota'])) {
            $tps = Tps::where('kode_tps', 'TPS-KOT-001')->where('status_aktif', true)->first();
            if ($tps) return $tps;
        }

        // 3. Cluster Gebog & Bae -> TPS3R Pagar Bumi Menawan (TPS-GBG-001)
        if ($kecamatanName && in_array(strtolower($kecamatanName), ['gebog', 'bae'])) {
            $tps = Tps::where('kode_tps', 'TPS-GBG-001')->where('status_aktif', true)->first();
            if ($tps) return $tps;
        }

        // 4. Cluster Dawe -> TPS3R Samirejo (TPS-DAW-001)
        if ($kecamatanName && strtolower($kecamatanName) === 'dawe') {
            $tps = Tps::where('kode_tps', 'TPS-DAW-001')->where('status_aktif', true)->first();
            if ($tps) return $tps;
        }

        // 5. Cluster Jati & Undaan -> TPS-JAT-001 (Loram Kulon) & TPS-JAT-002 (Jati Kulon)
        if ($kecamatanName && in_array(strtolower($kecamatanName), ['jati', 'undaan'])) {
            $tpsCandidate = Tps::whereIn('kode_tps', ['TPS-JAT-001', 'TPS-JAT-002'])
                ->where('status_aktif', true)
                ->get();

            if ($tpsCandidate->isNotEmpty()) {
                // Jika ada GPS koordinat, pilih yang terdekat
                if ($hasCoords) {
                    return $this->pickClosestFromList($tpsCandidate, $latFloat, $longFloat);
                }

                // Jika berdasarkan desa spesifik
                if ($desaName && in_array(strtolower($desaName), ['loram kulon', 'loram wetan', 'getaspejaten', 'ngembal kulon', 'megawon', 'tumpangkrasak'])) {
                    return $tpsCandidate->firstWhere('kode_tps', 'TPS-JAT-001') ?? $tpsCandidate->first();
                }

                if ($desaName && in_array(strtolower($desaName), ['jati kulon', 'jati wetan', 'jetiskapuan', 'pasuruhan kidul', 'pasuruhan lor', 'ploso', 'tanjungkarang'])) {
                    return $tpsCandidate->firstWhere('kode_tps', 'TPS-JAT-002') ?? $tpsCandidate->first();
                }

                return $tpsCandidate->first();
            }
        }

        // 6. Cluster Kaliwungu -> TPS-KLW-001 (Kedungdowo) & TPS-KLW-002 (Sidorekso)
        if ($kecamatanName && strtolower($kecamatanName) === 'kaliwungu') {
            $tpsCandidate = Tps::whereIn('kode_tps', ['TPS-KLW-001', 'TPS-KLW-002'])
                ->where('status_aktif', true)
                ->get();

            if ($tpsCandidate->isNotEmpty()) {
                if ($hasCoords) {
                    return $this->pickClosestFromList($tpsCandidate, $latFloat, $longFloat);
                }

                if ($desaName && in_array(strtolower($desaName), ['sidorekso', 'banget', 'blimbing kidul', 'gamong', 'kaliwungu', 'karangampel', 'papringan', 'setrokalangan'])) {
                    return $tpsCandidate->firstWhere('kode_tps', 'TPS-KLW-002') ?? $tpsCandidate->first();
                }

                return $tpsCandidate->firstWhere('kode_tps', 'TPS-KLW-001') ?? $tpsCandidate->first();
            }
        }

        // Fallback: Jika tidak cocok kecamatan, tapi ada GPS koordinat -> cari terdekat dari seluruh TPS aktif
        if ($hasCoords) {
            $allTps = Tps::where('status_aktif', true)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->get();

            if ($allTps->isNotEmpty()) {
                return $this->pickClosestFromList($allTps, $latFloat, $longFloat);
            }
        }

        // Fallback default: TPS aktif pertama
        return Tps::where('status_aktif', true)->first();
    }

    /**
     * Memilih TPS terdekat dari koleksi TPS menggunakan Haversine.
     */
    protected function pickClosestFromList(Collection $tpsList, float $lat, float $long): ?Tps
    {
        $closest = null;
        $minDist = INF;

        foreach ($tpsList as $tps) {
            $d = $tps->hitungJarakKm($lat, $long);
            if ($d !== null && $d < $minDist) {
                $minDist = $d;
                $closest = $tps;
            }
        }

        return $closest ?? $tpsList->first();
    }

    /**
     * Otomatis tetapkan TPS terdekat untuk satu Wajib Retribusi.
     */
    public function assignForWajibRetribusi(WajibRetribusi $wr): ?Tps
    {
        $lat = $wr->getEffectiveLatitude();
        $long = $wr->getEffectiveLongitude();

        $closestTps = $this->findClosestTps($lat, $long, $wr->kecamatan_id, $wr->desa_id);

        if ($closestTps) {
            $wr->tps_id = $closestTps->id;
            $wr->saveQuietly();
        }

        return $closestTps;
    }

    /**
     * Otomatis tetapkan TPS terdekat untuk Pengajuan Wajib Retribusi.
     */
    public function assignForPengajuan(PengajuanWajibRetribusi $pengajuan): ?Tps
    {
        $lat = is_numeric($pengajuan->lat) ? (float) $pengajuan->lat : null;
        $long = is_numeric($pengajuan->lokasi_long) ? (float) $pengajuan->lokasi_long : null;

        $closestTps = $this->findClosestTps($lat, $long, $pengajuan->kecamatan_id, $pengajuan->desa_id);

        if ($closestTps) {
            $pengajuan->tps_id = $closestTps->id;
            $pengajuan->saveQuietly();
        }

        return $closestTps;
    }

    /**
     * Sinkronisasi & assign ulang TPS untuk seluruh Wajib Retribusi.
     */
    public function assignAllWajibRetribusi(bool $forceReassign = false): int
    {
        $query = WajibRetribusi::query();
        if (!$forceReassign) {
            $query->whereNull('tps_id');
        }

        $wajibRetribusis = $query->get();
        $count = 0;

        foreach ($wajibRetribusis as $wr) {
            $tps = $this->assignForWajibRetribusi($wr);
            if ($tps) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Ambil daftar seluruh TPS terurut berdasarkan jarak dari titik koordinat.
     */
    public function getTpsSortedByDistance(float $lat, float $long): Collection
    {
        return Tps::with(['kecamatan', 'desa'])
            ->where('status_aktif', true)
            ->get()
            ->map(function ($tps) use ($lat, $long) {
                $tps->jarak_km = $tps->hitungJarakKm($lat, $long);
                return $tps;
            })
            ->sortBy('jarak_km')
            ->values();
    }
}
