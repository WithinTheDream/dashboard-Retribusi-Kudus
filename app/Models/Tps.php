<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tps extends Model
{
    use HasFactory;

    protected $table = 'tps';

    protected $guarded = ['id'];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'status_aktif' => 'boolean',
    ];

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class, 'kecamatan_id');
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class, 'desa_id');
    }

    public function wajibRetribusis(): HasMany
    {
        return $this->hasMany(WajibRetribusi::class, 'tps_id');
    }

    public function pengajuans(): HasMany
    {
        return $this->hasMany(PengajuanWajibRetribusi::class, 'tps_id');
    }

    public function pengambilanSampahs(): HasMany
    {
        return $this->hasMany(PengambilanSampah::class, 'tps_id');
    }

    public function penugasanWilayahs(): HasMany
    {
        return $this->hasMany(PenugasanWilayah::class, 'tps_id');
    }

    /**
     * Hitung jarak lurus (km) antara TPS ini dengan titik koordinat tertentu menggunakan formula Haversine.
     */
    public function hitungJarakKm(?float $lat, ?float $lng): ?float
    {
        if (is_null($lat) || is_null($lng) || is_null($this->latitude) || is_null($this->longitude)) {
            return null;
        }

        $earthRadius = 6371; // Radius bumi dalam kilometer

        $latFrom = deg2rad((float) $this->latitude);
        $lonFrom = deg2rad((float) $this->longitude);
        $latTo = deg2rad((float) $lat);
        $lonTo = deg2rad((float) $lng);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return round($angle * $earthRadius, 2);
    }
}

