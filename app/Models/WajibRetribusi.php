<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WajibRetribusi extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (WajibRetribusi $wr) {
            if (empty($wr->qr_code)) {
                $wr->qr_code = self::generateUniqueQrCode();
            }
        });
    }

    public static function generateUniqueQrCode(): string
    {
        do {
            $code = 'WRQR-'.strtoupper(Str::random(12));
        } while (self::where('qr_code', $code)->exists());

        return $code;
    }

    public function pengajuan()
    {
        return $this->belongsTo(PengajuanWajibRetribusi::class, 'pengajuan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function kecamatan()
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function desa()
    {
        return $this->belongsTo(Desa::class);
    }

    public function jenisRetribusi()
    {
        return $this->belongsTo(JenisRetribusi::class);
    }

    public function tps()
    {
        return $this->belongsTo(Tps::class, 'tps_id');
    }

    public function tagihans()
    {
        return $this->hasMany(Tagihan::class, 'wajib_retribusi_id');
    }

    public function pengambilanSampahs()
    {
        return $this->hasMany(PengambilanSampah::class, 'wajib_retribusi_id');
    }
}
