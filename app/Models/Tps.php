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
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'interval_hari' => 'integer',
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
}
