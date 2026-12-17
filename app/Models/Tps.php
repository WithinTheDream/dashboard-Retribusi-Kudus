<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tps extends Model
{
    use HasFactory;

    protected $table = 'tps';

    protected $fillable = [
        'kode_tps',
        'qr_code',
        'nama_tps',
        'alamat',
        'kecamatan_id',
        'desa_id',
        'latitude',
        'longitude',
        'kapasitas',
        'jadwal_hari',
        'interval_hari',
        'interval_override_hari',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'interval_hari' => 'integer',
            'interval_override_hari' => 'integer',
            'status_aktif' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Tps $tps) {
            if (empty($tps->qr_code)) {
                $tps->qr_code = self::generateUniqueQrCode();
            }
            if (empty($tps->kode_tps)) {
                $tps->kode_tps = 'TPS-'.strtoupper(Str::random(6));
            }
        });
    }

    public static function generateUniqueQrCode(): string
    {
        do {
            $code = 'TPSQR-'.strtoupper(Str::random(12));
        } while (self::where('qr_code', $code)->exists());

        return $code;
    }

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

    public function pengambilanSampahs(): HasMany
    {
        return $this->hasMany(PengambilanSampah::class, 'tps_id');
    }

    /**
     * Hitung jarak (km) dari koordinat input ke titik TPS menggunakan rumus Haversine.
     */
    public function hitungJarakKm(?float $lat, ?float $lng): ?float
    {
        if (
            $lat === null || $lng === null ||
            $this->latitude === null || $this->longitude === null ||
            ($lat == 0.0 && $lng == 0.0) ||
            ((float) $this->latitude == 0.0 && (float) $this->longitude == 0.0)
        ) {
            return null;
        }

        $earthRadiusKm = 6371.0;

        $latFrom = deg2rad((float) $this->latitude);
        $lonFrom = deg2rad((float) $this->longitude);
        $latTo = deg2rad($lat);
        $lonTo = deg2rad($lng);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return round($angle * $earthRadiusKm, 2);
    }
}
